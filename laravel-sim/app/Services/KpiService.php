<?php

namespace App\Services;

use App\Models\Equipo;
use App\Models\ReporteFalla;
use App\Models\OrdenTrabajo;
use App\Models\KpiDiario;
use App\Models\RegistroCombustible;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * KpiService — Calcula y persiste KPIs diarios del sistema
 *
 * Se llama desde el scheduler (app/Console/Kernel.php) una vez al día.
 * Los datos se guardan en la tabla `kpis_diarios` para consulta histórica.
 */
class KpiService
{
    /**
     * Calcular y guardar KPIs del día anterior (llamado a medianoche).
     */
    public function calcularYGuardarKpiDiario(Carbon $fecha = null): KpiDiario
    {
        $fecha = ($fecha ?? now()->subDay())->toDateString();

        // Evitar duplicados
        $existente = KpiDiario::where('fecha', $fecha)->first();
        if ($existente) {
            return $existente;
        }

        return KpiDiario::create([
            'fecha'                 => $fecha,
            'disponibilidad_pct'    => $this->calcularDisponibilidadFlota($fecha),
            'mtbf_horas'            => $this->calcularMTBF($fecha),
            'mttr_horas'            => $this->calcularMTTR($fecha),
            'ot_completadas'        => $this->contarOTCompletadas($fecha),
            'ot_pendientes'         => OrdenTrabajo::where('estado', 'PENDIENTE')->count(),
            'fallas_nuevas'         => ReporteFalla::whereDate('detectado_en', $fecha)->count(),
            'fallas_criticas'       => ReporteFalla::whereDate('detectado_en', $fecha)
                                        ->where('prioridad', 'CRITICA')->count(),
            'costo_mantenimiento'   => $this->calcularCostoMantenimiento($fecha),
            'costo_combustible'     => RegistroCombustible::whereDate('fecha_registro', $fecha)
                                        ->sum('costo_total'),
            'equipos_operativos'    => Equipo::where('estado', 'OPERATIVO')->where('activo', true)->count(),
            'equipos_totales'       => Equipo::where('activo', true)->count(),
        ]);
    }

    /**
     * Disponibilidad de la flota = promedio de disponibilidad individual.
     * Disponibilidad individual = horas_operacion / (horas_operacion + horas_parada + horas_mantenimiento)
     */
    public function calcularDisponibilidadFlota(string $fecha): float
    {
        $result = DB::table('reportes_diarios')
            ->whereDate('fecha', $fecha)
            ->selectRaw('
                SUM(horas_operacion) as total_op,
                SUM(horas_operacion + horas_parada + horas_mantenimiento) as total_horas
            ')
            ->first();

        if (!$result || $result->total_horas == 0) {
            // Fallback: porcentaje de equipos operativos
            $total = Equipo::where('activo', true)->count();
            if ($total == 0) return 0.0;
            $operativos = Equipo::where('activo', true)->where('estado', 'OPERATIVO')->count();
            return round(($operativos / $total) * 100, 2);
        }

        return round(($result->total_op / $result->total_horas) * 100, 2);
    }

    /**
     * MTBF (Mean Time Between Failures) en horas.
     * MTBF = Horas totales de operación / Número de fallas
     * Se calcula para el mes corriente.
     */
    public function calcularMTBF(string $fecha): ?float
    {
        $inicioMes = Carbon::parse($fecha)->startOfMonth()->toDateString();
        $fin       = $fecha;

        $horasOp = DB::table('reportes_diarios')
            ->whereBetween('fecha', [$inicioMes, $fin])
            ->sum('horas_operacion');

        $numFallas = ReporteFalla::whereBetween(DB::raw('DATE(detectado_en)'), [$inicioMes, $fin])->count();

        if ($numFallas == 0 || $horasOp == 0) return null;

        return round($horasOp / $numFallas, 2);
    }

    /**
     * MTTR (Mean Time To Repair) en horas.
     * MTTR = Suma de horas_inactividad / Número de fallas resueltas con horas registradas
     */
    public function calcularMTTR(string $fecha): ?float
    {
        $inicioMes = Carbon::parse($fecha)->startOfMonth()->toDateString();
        $fin       = $fecha;

        $result = ReporteFalla::whereIn('estado', ['RESUELTA', 'CERRADA'])
            ->whereBetween(DB::raw('DATE(resuelto_en)'), [$inicioMes, $fin])
            ->whereNotNull('horas_inactividad')
            ->selectRaw('AVG(horas_inactividad) as promedio, COUNT(*) as total')
            ->first();

        if (!$result || $result->total == 0) return null;

        return round($result->promedio, 2);
    }

    /**
     * OT completadas en un día específico.
     */
    public function contarOTCompletadas(string $fecha): int
    {
        return OrdenTrabajo::where('estado', 'COMPLETADA')
            ->whereDate('completado_en', $fecha)
            ->count();
    }

    /**
     * Costo total de mantenimiento de un día
     * (materiales + mano de obra de OTs completadas).
     */
    public function calcularCostoMantenimiento(string $fecha): float
    {
        return OrdenTrabajo::where('estado', 'COMPLETADA')
            ->whereDate('completado_en', $fecha)
            ->sum('costo_total');
    }

    /**
     * Obtiene histórico de KPIs para gráficas.
     *
     * @param int $dias Cantidad de días hacia atrás
     */
    public function historico(int $dias = 30): array
    {
        return KpiDiario::orderBy('fecha', 'desc')
            ->limit($dias)
            ->get(['fecha', 'disponibilidad_pct', 'mtbf_horas', 'mttr_horas',
                   'ot_completadas', 'fallas_nuevas', 'costo_mantenimiento'])
            ->reverse()
            ->values()
            ->toArray();
    }

    /**
     * Resumen consolidado del mes actual para el Dashboard web.
     */
    public function resumenMes(): array
    {
        $kpis = KpiDiario::whereMonth('fecha', now()->month)
            ->whereYear('fecha', now()->year)
            ->get();

        return [
            'disponibilidad_promedio' => round($kpis->avg('disponibilidad_pct') ?? 0, 1),
            'mtbf_promedio'           => round($kpis->avg('mtbf_horas') ?? 0, 1),
            'mttr_promedio'           => round($kpis->avg('mttr_horas') ?? 0, 1),
            'total_fallas'            => $kpis->sum('fallas_nuevas'),
            'total_ot_completadas'    => $kpis->sum('ot_completadas'),
            'costo_total_mant'        => round($kpis->sum('costo_mantenimiento'), 2),
            'costo_total_combustible' => round($kpis->sum('costo_combustible'), 2),
        ];
    }
}
