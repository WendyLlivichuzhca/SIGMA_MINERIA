<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReporteDiario;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Partes Diarios de Equipos
 * Base URL: /api/reportes-diarios
 */
class ReporteDiarioApiController extends Controller
{
    // GET /api/reportes-diarios
    public function index(Request $request): JsonResponse
    {
        $query = ReporteDiario::with(['equipo:id,nombre,codigo_interno', 'operador:id,nombre'])
            ->when($request->equipo_id, fn($q) => $q->where('equipo_id', $request->equipo_id))
            ->when($request->fecha,     fn($q) => $q->whereDate('fecha', $request->fecha))
            ->when($request->desde,     fn($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->hasta,     fn($q) => $q->whereDate('fecha', '<=', $request->hasta));

        // Operador solo ve sus propios reportes
        if ($request->user()->esOperador() && !$request->user()->esSupervisor()) {
            $query->where('operador_id', $request->user()->id);
        }

        $reportes = $query->orderBy('fecha', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $reportes->items(),
            'total'   => $reportes->total(),
        ]);
    }

    // POST /api/reportes-diarios  → Registrar parte diario desde campo
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'equipo_id'          => 'required|exists:equipos,id',
            'fecha'              => 'required|date',
            'turno'              => 'required|in:MAÑANA,TARDE,NOCHE',
            'horometro_inicio'   => 'nullable|numeric|min:0',
            'horometro_fin'      => 'nullable|numeric|min:0',
            'odometro_inicio'    => 'nullable|numeric|min:0',
            'odometro_fin'       => 'nullable|numeric|min:0',
            'horas_operacion'    => 'nullable|numeric|min:0|max:24',
            'horas_parada'       => 'nullable|numeric|min:0|max:24',
            'horas_mantenimiento'=> 'nullable|numeric|min:0|max:24',
            'estado_equipo'      => 'required|in:OPERATIVO,EN_MANTENIMIENTO,PARADO,INOPERATIVO',
            'actividad'          => 'nullable|string',
            'observaciones'      => 'nullable|string',
            'combustible_inicial'=> 'nullable|numeric|min:0',
            'combustible_final'  => 'nullable|numeric|min:0',
            'sincronizado'       => 'boolean',
        ]);

        // Verificar si ya existe reporte para este equipo/fecha/turno
        $existente = ReporteDiario::where('equipo_id', $request->equipo_id)
            ->where('fecha', $request->fecha)
            ->where('turno', $request->turno)
            ->first();

        if ($existente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe un reporte para este equipo, fecha y turno.',
                'data'    => ['id' => $existente->id],
            ], 409);
        }

        $reporte = ReporteDiario::create([
            'equipo_id'           => $request->equipo_id,
            'operador_id'         => $request->user()->id,
            'fecha'               => $request->fecha,
            'turno'               => $request->turno,
            'horometro_inicio'    => $request->horometro_inicio,
            'horometro_fin'       => $request->horometro_fin,
            'odometro_inicio'     => $request->odometro_inicio,
            'odometro_fin'        => $request->odometro_fin,
            'horas_operacion'     => $request->horas_operacion ?? 0,
            'horas_parada'        => $request->horas_parada ?? 0,
            'horas_mantenimiento' => $request->horas_mantenimiento ?? 0,
            'estado_equipo'       => $request->estado_equipo,
            'actividad'           => $request->actividad,
            'observaciones'       => $request->observaciones,
            'combustible_inicial' => $request->combustible_inicial,
            'combustible_final'   => $request->combustible_final,
            'sincronizado'        => $request->boolean('sincronizado', true),
        ]);
        // boot() del modelo auto-actualiza horometro/odometro del equipo

        return response()->json([
            'success' => true,
            'message' => 'Parte diario registrado.',
            'data'    => ['id' => $reporte->id],
        ], 201);
    }

    // GET /api/reportes-diarios/{id}
    public function show(int $id): JsonResponse
    {
        $reporte = ReporteDiario::with([
            'equipo:id,nombre,codigo_interno',
            'operador:id,nombre,cargo',
        ])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $reporte]);
    }

    // GET /api/reportes-diarios/disponibilidad/{equipoId}
    // Resumen de disponibilidad de un equipo en el mes actual
    public function disponibilidad(int $equipoId): JsonResponse
    {
        $equipo = Equipo::findOrFail($equipoId);

        $reportesMes = ReporteDiario::where('equipo_id', $equipoId)
            ->whereMonth('fecha', now()->month)
            ->whereYear('fecha', now()->year)
            ->get();

        $totalHoras       = $reportesMes->sum('horas_operacion')
                          + $reportesMes->sum('horas_parada')
                          + $reportesMes->sum('horas_mantenimiento');

        $horasOperacion   = $reportesMes->sum('horas_operacion');
        $disponibilidad   = $totalHoras > 0
            ? round(($horasOperacion / $totalHoras) * 100, 1)
            : null;

        return response()->json([
            'success'         => true,
            'equipo'          => ['id' => $equipo->id, 'nombre' => $equipo->nombre],
            'mes'             => now()->format('Y-m'),
            'total_reportes'  => $reportesMes->count(),
            'horas_operacion' => $horasOperacion,
            'horas_parada'    => $reportesMes->sum('horas_parada'),
            'horas_mantenimiento' => $reportesMes->sum('horas_mantenimiento'),
            'disponibilidad_pct'  => $disponibilidad,
        ]);
    }
}
