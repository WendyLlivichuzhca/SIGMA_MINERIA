<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\ReporteFalla;
use App\Models\OrdenTrabajo;
use App\Models\Repuesto;
use App\Models\KpiDiario;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * API para Flutter: Dashboard / Home KPIs
 * Base URL: /api/dashboard
 */
class DashboardApiController extends Controller
{
    // GET /api/dashboard  → Resumen general para pantalla home de Flutter
    public function index(Request $request): JsonResponse
    {
        $userId    = $request->user()->id;
        $isMecanico = $request->user()->esMecanico() && !$request->user()->esSupervisor();

        // ── KPIs de Equipos ────────────────────────────────────────
        $equipos = [
            'total'          => Equipo::where('activo', true)->count(),
            'operativos'     => Equipo::where('estado', 'OPERATIVO')->count(),
            'en_mantenimiento'=> Equipo::where('estado', 'EN_MANTENIMIENTO')->count(),
            'criticos'       => Equipo::where('criticidad', 'CRITICA')->where('activo', true)->count(),
            'mant_proximo'   => Equipo::where('activo', true)->get()
                ->filter(fn($e) => in_array($e->estadoMantenimiento(), ['VENCIDO', 'CRITICO', 'PROXIMO']))
                ->count(),
        ];

        // ── KPIs de Fallas ─────────────────────────────────────────
        $fallasQuery = ReporteFalla::whereIn('estado', ['ABIERTA', 'EN_PROCESO']);
        if ($isMecanico) {
            $fallasQuery->where('asignado_a_id', $userId);
        }
        $fallasActivas = $fallasQuery->get();

        $fallas = [
            'abiertas'   => $fallasActivas->where('estado', 'ABIERTA')->count(),
            'en_proceso' => $fallasActivas->where('estado', 'EN_PROCESO')->count(),
            'criticas'   => $fallasActivas->where('prioridad', 'CRITICA')->count(),
            'vencidas'   => $fallasActivas->filter(fn($f) => $f->estaVencida())->count(),
        ];

        // ── KPIs de Órdenes de Trabajo ─────────────────────────────
        $otQuery = OrdenTrabajo::whereIn('estado', ['PENDIENTE', 'EN_PROCESO']);
        if ($isMecanico) {
            $otQuery->where('asignado_a_id', $userId);
        }
        $otActivas = $otQuery->get();

        $ot = [
            'pendientes'  => $otActivas->where('estado', 'PENDIENTE')->count(),
            'en_proceso'  => $otActivas->where('estado', 'EN_PROCESO')->count(),
            'completadas_hoy' => OrdenTrabajo::where('estado', 'COMPLETADA')
                ->whereDate('completado_en', today())
                ->when($isMecanico, fn($q) => $q->where('asignado_a_id', $userId))
                ->count(),
        ];

        // ── KPIs de Inventario ─────────────────────────────────────
        $inventario = [
            'criticos'  => Repuesto::whereRaw('stock_actual = 0')->where('activo', true)->count(),
            'bajo_minimo'=> Repuesto::whereRaw('stock_actual <= stock_minimo AND stock_actual > 0')
                ->where('activo', true)->count(),
        ];

        // ── Disponibilidad del mes (promedio flota) ────────────────
        $kpiMes = KpiDiario::whereMonth('fecha', now()->month)
            ->whereYear('fecha', now()->year)
            ->whereNotNull('disponibilidad_pct')
            ->avg('disponibilidad_pct');

        // ── Fallas recientes (últimas 5) ───────────────────────────
        $fallaRecientes = ReporteFalla::with('equipo:id,nombre,codigo_interno')
            ->when($isMecanico, fn($q) => $q->where('asignado_a_id', $userId))
            ->orderBy('detectado_en', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($f) => [
                'id'       => $f->id,
                'codigo'   => $f->codigo,
                'titulo'   => $f->titulo,
                'prioridad'=> $f->prioridad,
                'estado'   => $f->estado,
                'equipo'   => $f->equipo?->nombre,
                'hace'     => $f->detectado_en?->diffForHumans(),
            ]);

        // ── OT asignadas al usuario (si es mecánico) ──────────────
        $misOt = $isMecanico
            ? OrdenTrabajo::with('equipo:id,nombre')
                ->where('asignado_a_id', $userId)
                ->whereIn('estado', ['PENDIENTE', 'EN_PROCESO'])
                ->orderByRaw("FIELD(prioridad,'CRITICA','ALTA','MEDIA','BAJA')")
                ->limit(5)
                ->get()
                ->map(fn($ot) => [
                    'id'        => $ot->id,
                    'codigo'    => $ot->codigo,
                    'titulo'    => $ot->titulo,
                    'prioridad' => $ot->prioridad,
                    'estado'    => $ot->estado,
                    'equipo'    => $ot->equipo?->nombre,
                ])
            : [];

        // ── Notificaciones sin leer ────────────────────────────────
        $notifSinLeer = Notificacion::where('usuario_id', $userId)
            ->where('leida', false)
            ->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'equipos'               => $equipos,
                'fallas'                => $fallas,
                'ordenes_trabajo'       => $ot,
                'inventario'            => $inventario,
                'disponibilidad_mes_pct'=> $kpiMes ? round($kpiMes, 1) : null,
                'fallas_recientes'      => $fallaRecientes,
                'mis_ordenes'           => $misOt,
                'notificaciones_sin_leer'=> $notifSinLeer,
                'generado_en'           => now()->toIso8601String(),
            ],
        ]);
    }

    // GET /api/dashboard/kpis-historicos?dias=30
    public function kpisHistoricos(Request $request): JsonResponse
    {
        $dias = min((int) ($request->dias ?? 30), 90);

        $kpis = KpiDiario::orderBy('fecha', 'desc')
            ->limit($dias)
            ->get(['fecha', 'disponibilidad_pct', 'mtbf_horas', 'mttr_horas',
                   'ot_completadas', 'fallas_nuevas', 'costo_mantenimiento'])
            ->reverse()
            ->values();

        return response()->json([
            'success' => true,
            'dias'    => $dias,
            'data'    => $kpis,
        ]);
    }

    // GET /api/dashboard/equipos-criticos
    public function equiposCriticos(): JsonResponse
    {
        $equipos = Equipo::where('activo', true)
            ->with('ubicacion:id,nombre')
            ->get()
            ->filter(fn($e) => in_array($e->estadoMantenimiento(), ['VENCIDO', 'CRITICO'])
                            || $e->fallaActiva() !== null
                            || $e->criticidad === 'CRITICA')
            ->map(fn($e) => [
                'id'                 => $e->id,
                'nombre'             => $e->nombre,
                'codigo_interno'     => $e->codigo_interno,
                'estado'             => $e->estado,
                'criticidad'         => $e->criticidad,
                'estado_mantenimiento'=> $e->estadoMantenimiento(),
                'horas_hasta_mant'   => $e->horasHastaMantenimiento(),
                'falla_activa'       => $e->fallaActiva()?->only(['id', 'codigo', 'titulo', 'prioridad']),
                'ubicacion'          => $e->ubicacion?->nombre,
            ])
            ->sortByDesc('criticidad')
            ->values();

        return response()->json(['success' => true, 'data' => $equipos]);
    }
}
