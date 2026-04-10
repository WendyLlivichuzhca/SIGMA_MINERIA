<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReporteFalla;
use App\Models\RegistroCombustible;
use App\Models\ReporteDiario;
use App\Models\ChecklistOrdenTrabajo;
use App\Models\MaterialOrdenTrabajo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * API para Flutter: Sincronización Offline-First
 * Base URL: /api/sync
 *
 * Permite subir en lote registros creados offline en Flutter
 * y descargar cambios del servidor desde una fecha dada.
 */
class SincronizacionApiController extends Controller
{
    /**
     * POST /api/sync/push
     *
     * Flutter envía un JSON con arrays de registros creados/modificados
     * mientras estuvo sin conexión. El servidor los procesa y responde
     * con los IDs definitivos del servidor para actualizar el cliente.
     *
     * Cuerpo esperado:
     * {
     *   "fallas":           [...],
     *   "combustible":      [...],
     *   "reportes_diarios": [...],
     *   "checklist_items":  [...],
     *   "materiales":       [...]
     * }
     */
    public function push(Request $request): JsonResponse
    {
        $resultados = [
            'fallas'           => [],
            'combustible'      => [],
            'reportes_diarios' => [],
            'checklist_items'  => [],
            'materiales'       => [],
            'errores'          => [],
        ];

        DB::beginTransaction();
        try {
            // ── Fallas ─────────────────────────────────────────────
            foreach (($request->fallas ?? []) as $fallaData) {
                try {
                    $falla = ReporteFalla::create(array_merge($fallaData, [
                        'reportado_por_id' => $request->user()->id,
                        'sincronizado'     => true,
                    ]));
                    $resultados['fallas'][] = [
                        'local_id'   => $fallaData['local_id'] ?? null,
                        'servidor_id'=> $falla->id,
                        'codigo'     => $falla->codigo,
                    ];
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'entidad'  => 'falla',
                        'local_id' => $fallaData['local_id'] ?? null,
                        'error'    => $e->getMessage(),
                    ];
                }
            }

            // ── Combustible ────────────────────────────────────────
            foreach (($request->combustible ?? []) as $combData) {
                try {
                    $registro = RegistroCombustible::create(array_merge($combData, [
                        'operador_id'  => $request->user()->id,
                        'sincronizado' => true,
                    ]));
                    $resultados['combustible'][] = [
                        'local_id'   => $combData['local_id'] ?? null,
                        'servidor_id'=> $registro->id,
                    ];
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'entidad'  => 'combustible',
                        'local_id' => $combData['local_id'] ?? null,
                        'error'    => $e->getMessage(),
                    ];
                }
            }

            // ── Reportes Diarios ───────────────────────────────────
            foreach (($request->reportes_diarios ?? []) as $rdData) {
                try {
                    // Evitar duplicados por equipo/fecha/turno
                    $existente = ReporteDiario::where('equipo_id', $rdData['equipo_id'])
                        ->where('fecha', $rdData['fecha'])
                        ->where('turno', $rdData['turno'])
                        ->first();

                    if ($existente) {
                        $resultados['reportes_diarios'][] = [
                            'local_id'    => $rdData['local_id'] ?? null,
                            'servidor_id' => $existente->id,
                            'duplicado'   => true,
                        ];
                        continue;
                    }

                    $reporte = ReporteDiario::create(array_merge($rdData, [
                        'operador_id'  => $request->user()->id,
                        'sincronizado' => true,
                    ]));
                    $resultados['reportes_diarios'][] = [
                        'local_id'   => $rdData['local_id'] ?? null,
                        'servidor_id'=> $reporte->id,
                    ];
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'entidad'  => 'reporte_diario',
                        'local_id' => $rdData['local_id'] ?? null,
                        'error'    => $e->getMessage(),
                    ];
                }
            }

            // ── Checklist OT ───────────────────────────────────────
            foreach (($request->checklist_items ?? []) as $itemData) {
                try {
                    $item = ChecklistOrdenTrabajo::find($itemData['id']);
                    if ($item && $itemData['completado']) {
                        $item->completar();
                    }
                    $resultados['checklist_items'][] = [
                        'id'         => $itemData['id'],
                        'sincronizado'=> true,
                    ];
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'entidad' => 'checklist',
                        'id'      => $itemData['id'] ?? null,
                        'error'   => $e->getMessage(),
                    ];
                }
            }

            // ── Materiales OT ──────────────────────────────────────
            foreach (($request->materiales ?? []) as $matData) {
                try {
                    $material = MaterialOrdenTrabajo::create($matData);
                    $resultados['materiales'][] = [
                        'local_id'   => $matData['local_id'] ?? null,
                        'servidor_id'=> $material->id,
                    ];
                } catch (\Exception $e) {
                    $resultados['errores'][] = [
                        'entidad'  => 'material',
                        'local_id' => $matData['local_id'] ?? null,
                        'error'    => $e->getMessage(),
                    ];
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SyncPush error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error crítico en sincronización: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success'     => true,
            'message'     => 'Sincronización completada.',
            'resultados'  => $resultados,
            'errores_count' => count($resultados['errores']),
        ]);
    }

    /**
     * GET /api/sync/pull?desde=2025-01-15T10:00:00
     *
     * Flutter descarga todos los cambios en el servidor
     * posteriores a la fecha `desde` para actualizar su BD local.
     */
    public function pull(Request $request): JsonResponse
    {
        $request->validate(['desde' => 'required|date']);

        $desde = $request->desde;
        $userId = $request->user()->id;
        $esMecanico = $request->user()->esMecanico() && !$request->user()->esSupervisor();

        // Cambios en órdenes de trabajo
        $otQuery = \App\Models\OrdenTrabajo::with(['equipo:id,nombre,codigo_interno', 'checklist'])
            ->where('updated_at', '>', $desde);
        if ($esMecanico) {
            $otQuery->where('asignado_a_id', $userId);
        }

        // Cambios en fallas
        $fallasQuery = ReporteFalla::with('equipo:id,nombre')
            ->where('updated_at', '>', $desde);
        if ($esMecanico) {
            $fallasQuery->where('asignado_a_id', $userId);
        }

        // Equipos actualizados
        $equipos = \App\Models\Equipo::where('updated_at', '>', $desde)
            ->select('id', 'nombre', 'codigo_interno', 'estado', 'horometro_actual',
                     'odometro_actual', 'updated_at')
            ->get();

        // Notificaciones no leídas del usuario
        $notificaciones = \App\Models\Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get(['id', 'tipo', 'titulo', 'mensaje', 'referencia_id', 'tipo_referencia', 'created_at']);

        return response()->json([
            'success'        => true,
            'desde'          => $desde,
            'servidor_ahora' => now()->toIso8601String(),
            'data'           => [
                'ordenes_trabajo' => $otQuery->limit(50)->get(),
                'fallas'          => $fallasQuery->limit(50)->get(),
                'equipos'         => $equipos,
                'notificaciones'  => $notificaciones,
            ],
        ]);
    }

    /**
     * GET /api/sync/status
     * Retorna contadores de registros pendientes de sincronizar en el servidor
     * (útil para que Flutter sepa si hay datos frescos)
     */
    public function status(Request $request): JsonResponse
    {
        $userId   = $request->user()->id;
        $isMecanico = $request->user()->esMecanico() && !$request->user()->esSupervisor();

        $otPendientes = \App\Models\OrdenTrabajo::where('estado', 'PENDIENTE')
            ->when($isMecanico, fn($q) => $q->where('asignado_a_id', $userId))
            ->count();

        $fallasPendientes = ReporteFalla::whereIn('estado', ['ABIERTA', 'EN_PROCESO'])
            ->when($isMecanico, fn($q) => $q->where('asignado_a_id', $userId))
            ->count();

        $notifSinLeer = \App\Models\Notificacion::where('usuario_id', $userId)
            ->where('leida', false)->count();

        return response()->json([
            'success'           => true,
            'servidor_ahora'    => now()->toIso8601String(),
            'ot_pendientes'     => $otPendientes,
            'fallas_activas'    => $fallasPendientes,
            'notificaciones'    => $notifSinLeer,
        ]);
    }
}
