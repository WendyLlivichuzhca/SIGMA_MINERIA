<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlanMantenimiento;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Planes de Mantenimiento
 * Base URL: /api/planes-mantenimiento
 */
class PlanMantenimientoApiController extends Controller
{
    // GET /api/planes-mantenimiento  → Lista de planes activos
    public function index(Request $request): JsonResponse
    {
        $query = PlanMantenimiento::with(['equipo:id,nombre,codigo_interno', 'tareas'])
            ->where('activo', true)
            ->when($request->equipo_id, fn($q) => $q->where('equipo_id', $request->equipo_id))
            ->when($request->tipo,      fn($q) => $q->where('tipo', $request->tipo));

        $planes = $query->get()->map(fn($p) => [
            'id'                  => $p->id,
            'nombre'              => $p->nombre,
            'tipo'                => $p->tipo,
            'equipo'              => $p->equipo?->only(['id', 'nombre', 'codigo_interno']),
            'intervalo_horas'     => $p->intervalo_horas,
            'intervalo_dias'      => $p->intervalo_dias,
            'ultima_ejecucion'    => $p->ultima_ejecucion?->toDateString(),
            'proxima_ejecucion'   => $p->proxima_ejecucion?->toDateString(),
            'estado_vencimiento'  => $p->estadoVencimiento(),
            'total_tareas'        => $p->tareas->count(),
        ]);

        return response()->json(['success' => true, 'data' => $planes]);
    }

    // GET /api/planes-mantenimiento/proximos  → Planes que vencen pronto (alerta)
    public function proximos(): JsonResponse
    {
        $planes = PlanMantenimiento::with(['equipo:id,nombre,codigo_interno'])
            ->where('activo', true)
            ->get()
            ->filter(fn($p) => in_array($p->estadoVencimiento(), ['VENCIDO', 'CRITICO', 'PROXIMO']))
            ->map(fn($p) => [
                'id'                 => $p->id,
                'nombre'             => $p->nombre,
                'tipo'               => $p->tipo,
                'equipo'             => $p->equipo?->nombre,
                'equipo_id'          => $p->equipo_id,
                'estado_vencimiento' => $p->estadoVencimiento(),
                'proxima_ejecucion'  => $p->proxima_ejecucion?->toDateString(),
            ])
            ->sortBy('proxima_ejecucion')
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $planes,
            'total'   => $planes->count(),
        ]);
    }

    // GET /api/planes-mantenimiento/{id}
    public function show(int $id): JsonResponse
    {
        $plan = PlanMantenimiento::with([
            'equipo:id,nombre,codigo_interno,horometro_actual',
            'tareas',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => array_merge($plan->toArray(), [
                'estado_vencimiento' => $plan->estadoVencimiento(),
            ]),
        ]);
    }

    // POST /api/planes-mantenimiento/{id}/generar-ot
    // Genera una OT a partir de este plan de mantenimiento
    public function generarOT(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'asignado_a_id'   => 'nullable|exists:usuarios,id',
            'programado_en'   => 'nullable|date',
        ]);

        $plan = PlanMantenimiento::with(['equipo', 'tareas'])->findOrFail($id);

        $ot = $plan->generarOrdenTrabajo(
            $request->user()->id,
            $request->asignado_a_id,
            $request->programado_en
        );

        return response()->json([
            'success' => true,
            'message' => "OT generada desde plan: {$plan->nombre}",
            'data'    => [
                'ot_id'     => $ot->id,
                'ot_codigo' => $ot->codigo,
            ],
        ], 201);
    }
}
