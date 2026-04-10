<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReporteFalla;
use App\Models\Equipo;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * API para Flutter: Registro y gestión de fallas
 * Base URL: /api/fallas
 */
class FallaApiController extends Controller
{
    // GET /api/fallas
    public function index(Request $request): JsonResponse
    {
        $query = ReporteFalla::with(['equipo:id,nombre,codigo_interno', 'reportadoPor:id,nombre', 'asignadoA:id,nombre'])
            ->when($request->estado,    fn($q) => $q->where('estado', $request->estado))
            ->when($request->prioridad, fn($q) => $q->where('prioridad', $request->prioridad))
            ->when($request->equipo_id, fn($q) => $q->where('equipo_id', $request->equipo_id))
            ->when($request->solo_activas, fn($q) => $q->activas())
            ->when($request->mis_fallas, fn($q) => $q->where('asignado_a_id', $request->user()->id));

        // Mecánico solo ve sus fallas asignadas
        if ($request->user()->esmecanico() && !$request->user()->esSupervisor()) {
            $query->where('asignado_a_id', $request->user()->id);
        }

        $fallas = $query->latest('detectado_en')->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $fallas->items(),
            'pagina'  => $fallas->currentPage(),
            'total'   => $fallas->total(),
        ]);
    }

    // POST /api/fallas  → Reportar nueva falla desde Flutter
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'equipo_id'         => 'required|exists:equipos,id',
            'titulo'            => 'required|string|max:255',
            'descripcion'       => 'required|string',
            'tipo_falla'        => 'required|in:MECANICA,ELECTRICA,HIDRAULICA,NEUMATICA,ESTRUCTURAL,OTRO',
            'prioridad'         => 'required|in:BAJA,MEDIA,ALTA,CRITICA',
            'impacto_produccion'=> 'required|in:NINGUNO,PARCIAL,TOTAL',
            'ubicacion_id'      => 'nullable|exists:ubicaciones,id',
            'horometro_falla'   => 'nullable|numeric',
            'fotos'             => 'nullable|array',
            'fotos.*'           => 'nullable|string', // base64 desde Flutter
            'detectado_en'      => 'nullable|date',
        ]);

        // Procesar fotos enviadas en base64 desde Flutter
        $rutasFotos = [];
        if ($request->fotos) {
            foreach ($request->fotos as $index => $fotoBase64) {
                if (str_contains($fotoBase64, ',')) {
                    $fotoBase64 = explode(',', $fotoBase64)[1];
                }
                $nombre = 'fallas/' . uniqid() . '_' . $index . '.jpg';
                Storage::disk('public')->put($nombre, base64_decode($fotoBase64));
                $rutasFotos[] = $nombre;
            }
        }

        $falla = ReporteFalla::create([
            'equipo_id'          => $request->equipo_id,
            'reportado_por_id'   => $request->user()->id,
            'ubicacion_id'       => $request->ubicacion_id,
            'titulo'             => $request->titulo,
            'descripcion'        => $request->descripcion,
            'tipo_falla'         => $request->tipo_falla,
            'prioridad'          => $request->prioridad,
            'impacto_produccion' => $request->impacto_produccion,
            'fotos'              => !empty($rutasFotos) ? json_encode($rutasFotos) : null,
            'detectado_en'       => $request->detectado_en ?? now(),
            'sincronizado'       => true,
        ]);

        // Actualizar estado del equipo si impacto total
        if ($request->impacto_produccion === 'TOTAL') {
            Equipo::where('id', $request->equipo_id)
                ->update(['estado' => 'EN_MANTENIMIENTO']);
        }

        // Actualizar horómetro del equipo si se envió
        if ($request->horometro_falla) {
            Equipo::where('id', $request->equipo_id)
                ->where('horometro_actual', '<', $request->horometro_falla)
                ->update(['horometro_actual' => $request->horometro_falla]);
        }

        // Notificar a supervisores
        $this->notificarSupervisores($falla);

        return response()->json([
            'success' => true,
            'message' => 'Falla registrada exitosamente.',
            'data'    => [
                'id'     => $falla->id,
                'codigo' => $falla->codigo,
            ],
        ], 201);
    }

    // GET /api/fallas/{id}
    public function show(int $id): JsonResponse
    {
        $falla = ReporteFalla::with([
            'equipo:id,nombre,codigo_interno,foto',
            'reportadoPor:id,nombre,cargo',
            'asignadoA:id,nombre,cargo',
            'ubicacion:id,nombre',
            'ordenTrabajo:id,codigo,estado',
        ])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $falla]);
    }

    // PATCH /api/fallas/{id}  → Actualizar estado, asignar, resolver
    public function update(Request $request, int $id): JsonResponse
    {
        $falla = ReporteFalla::findOrFail($id);

        $request->validate([
            'estado'           => 'nullable|in:ABIERTA,EN_PROCESO,RESUELTA,CERRADA,CANCELADA',
            'asignado_a_id'    => 'nullable|exists:usuarios,id',
            'causa_raiz'       => 'nullable|string',
            'accion_correctiva'=> 'nullable|string',
            'horas_inactividad'=> 'nullable|numeric',
        ]);

        $datos = $request->only(['estado', 'asignado_a_id', 'causa_raiz', 'accion_correctiva', 'horas_inactividad']);

        if ($request->estado === 'RESUELTA') {
            $datos['resuelto_en'] = now();
            // Restaurar estado del equipo
            Equipo::where('id', $falla->equipo_id)
                ->where('estado', 'EN_MANTENIMIENTO')
                ->update(['estado' => 'OPERATIVO']);
        }

        $falla->update($datos);

        return response()->json([
            'success' => true,
            'message' => 'Falla actualizada.',
            'data'    => $falla->fresh(),
        ]);
    }

    // ─── Notificar supervisores de falla nueva ────────────────────
    private function notificarSupervisores(ReporteFalla $falla): void
    {
        $supervisores = Usuario::whereHas('rol', fn($q) => $q->whereIn('nombre', ['Admin', 'Supervisor']))
            ->where('activo', true)
            ->pluck('id');

        foreach ($supervisores as $supId) {
            Notificacion::create([
                'usuario_id'      => $supId,
                'tipo'            => 'FALLA_' . $falla->prioridad,
                'titulo'          => "Nueva falla {$falla->prioridad}: {$falla->titulo}",
                'mensaje'         => "Equipo: {$falla->equipo?->nombre} · " . $falla->descripcion,
                'tipo_referencia' => 'reportes_fallas',
                'referencia_id'   => $falla->id,
            ]);
        }
    }
}
