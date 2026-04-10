<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrdenTrabajo;
use App\Models\MaterialOrdenTrabajo;
use App\Models\Repuesto;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Órdenes de Trabajo
 * Base URL: /api/ordenes-trabajo
 */
class OrdenTrabajoApiController extends Controller
{
    // GET /api/ordenes-trabajo
    public function index(Request $request): JsonResponse
    {
        $query = OrdenTrabajo::with([
            'equipo:id,nombre,codigo_interno,foto',
            'asignadoA:id,nombre',
            'checklist',
        ])
        ->when($request->estado,    fn($q) => $q->where('estado', $request->estado))
        ->when($request->prioridad, fn($q) => $q->where('prioridad', $request->prioridad))
        ->when($request->tipo,      fn($q) => $q->where('tipo', $request->tipo))
        ->when($request->equipo_id, fn($q) => $q->where('equipo_id', $request->equipo_id));

        // Mecánico solo ve sus OT asignadas
        if ($request->user()->esmecanico() && !$request->user()->esSupervisor()) {
            $query->where('asignado_a_id', $request->user()->id);
        }

        $ordenes = $query->orderByRaw("FIELD(prioridad,'CRITICA','ALTA','MEDIA','BAJA')")
            ->orderBy('creado_en', 'desc')
            ->paginate(20);

        $items = collect($ordenes->items())->map(fn($ot) => [
            'id'                   => $ot->id,
            'codigo'               => $ot->codigo,
            'tipo'                 => $ot->tipo,
            'prioridad'            => $ot->prioridad,
            'estado'               => $ot->estado,
            'titulo'               => $ot->titulo,
            'equipo'               => $ot->equipo?->only(['id', 'nombre', 'codigo_interno', 'foto']),
            'asignado_a'           => $ot->asignadoA?->only(['id', 'nombre']),
            'programado_en'        => $ot->programado_en?->toDateTimeString(),
            'horas_estimadas'      => $ot->horas_estimadas,
            'porcentaje_checklist' => $ot->porcentajeChecklist(),
            'color_estado'         => $ot->colorEstado(),
            'puede_iniciar'        => $ot->puedeIniciar(),
            'puede_completar'      => $ot->puedeCompletar(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $items,
            'total'   => $ordenes->total(),
        ]);
    }

    // GET /api/ordenes-trabajo/{id}
    public function show(int $id): JsonResponse
    {
        $ot = OrdenTrabajo::with([
            'equipo',
            'asignadoA:id,nombre,cargo,telefono',
            'creadoPor:id,nombre',
            'reporteFalla:id,codigo,descripcion,tipo_falla',
            'materiales.repuesto:id,nombre,numero_parte,unidad_medida',
            'checklist',
            'ubicacion:id,nombre',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => array_merge($ot->toArray(), [
                'porcentaje_checklist' => $ot->porcentajeChecklist(),
                'puede_iniciar'        => $ot->puedeIniciar(),
                'puede_completar'      => $ot->puedeCompletar(),
            ]),
        ]);
    }

    // PATCH /api/ordenes-trabajo/{id}/iniciar
    public function iniciar(Request $request, int $id): JsonResponse
    {
        $ot = OrdenTrabajo::findOrFail($id);

        if (!$ot->puedeIniciar()) {
            return response()->json(['success' => false, 'message' => 'La OT no está en estado PENDIENTE.'], 422);
        }

        $ot->update([
            'estado'           => 'EN_PROCESO',
            'iniciado_en'      => now(),
            'asignado_a_id'    => $ot->asignado_a_id ?? $request->user()->id,
            'actualizado_por_id' => $request->user()->id,
        ]);

        return response()->json(['success' => true, 'message' => 'OT iniciada.', 'data' => $ot->fresh()]);
    }

    // PATCH /api/ordenes-trabajo/{id}/completar
    public function completar(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'horas_reales'     => 'required|numeric|min:0',
            'horas_inactividad'=> 'nullable|numeric|min:0',
            'costo_mano_obra'  => 'nullable|numeric|min:0',
            'causa_raiz'       => 'nullable|string',
            'notas'            => 'nullable|string',
        ]);

        $ot = OrdenTrabajo::findOrFail($id);

        if (!$ot->puedeCompletar()) {
            return response()->json(['success' => false, 'message' => 'La OT no puede completarse en su estado actual.'], 422);
        }

        $ot->update([
            'estado'             => 'COMPLETADA',
            'completado_en'      => now(),
            'horas_reales'       => $request->horas_reales,
            'horas_inactividad'  => $request->horas_inactividad,
            'costo_mano_obra'    => $request->costo_mano_obra ?? 0,
            'causa_raiz'         => $request->causa_raiz,
            'notas'              => $request->notas,
            'actualizado_por_id' => $request->user()->id,
        ]);

        // calcularCostoTotal() se llama en el boot del modelo

        return response()->json([
            'success' => true,
            'message' => 'OT completada exitosamente.',
            'data'    => $ot->fresh(),
        ]);
    }

    // POST /api/ordenes-trabajo/{id}/materiales  → Agregar repuesto usado
    public function agregarMaterial(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'repuesto_id'   => 'nullable|exists:repuestos,id',
            'descripcion'   => 'required|string',
            'cantidad'      => 'required|numeric|min:0.01',
            'costo_unitario'=> 'required|numeric|min:0',
            'de_inventario' => 'boolean',
        ]);

        $ot = OrdenTrabajo::findOrFail($id);

        // Verificar stock si viene de inventario
        if ($request->de_inventario && $request->repuesto_id) {
            $repuesto = Repuesto::findOrFail($request->repuesto_id);
            if ($repuesto->stock_actual < $request->cantidad) {
                return response()->json([
                    'success' => false,
                    'message' => "Stock insuficiente. Disponible: {$repuesto->stock_actual} {$repuesto->unidad_medida}",
                ], 422);
            }
            // Descontar del inventario
            $repuesto->registrarEgreso($request->cantidad, $request->user()->id, 'ordenes_trabajo', $ot->id);
        }

        $material = MaterialOrdenTrabajo::create([
            'orden_trabajo_id' => $ot->id,
            'repuesto_id'      => $request->repuesto_id,
            'descripcion'      => $request->descripcion,
            'cantidad'         => $request->cantidad,
            'costo_unitario'   => $request->costo_unitario,
            'de_inventario'    => $request->boolean('de_inventario', true),
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Material registrado.',
            'data'     => $material,
        ], 201);
    }

    // PATCH /api/ordenes-trabajo/{id}/checklist/{itemId}
    public function completarChecklist(Request $request, int $id, int $itemId): JsonResponse
    {
        $ot = OrdenTrabajo::findOrFail($id);
        $item = $ot->checklist()->findOrFail($itemId);
        $item->completar();

        return response()->json([
            'success'              => true,
            'message'              => 'Tarea completada.',
            'porcentaje_checklist' => $ot->fresh()->porcentajeChecklist(),
        ]);
    }
}
