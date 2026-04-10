<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Services\KpiService;
use App\Services\AlertaService;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * En cPanel, configurar el cron job:
     * * * * * * cd /home/tuusuario/laravel-sim && php artisan schedule:run >> /dev/null 2>&1
     */
    protected function schedule(Schedule $schedule): void
    {
        // ── KPIs diarios: calcular a medianoche ─────────────────────────
        $schedule->call(function () {
            app(KpiService::class)->calcularYGuardarKpiDiario();
        })
        ->dailyAt('00:05')
        ->name('kpi-diario')
        ->withoutOverlapping()
        ->onFailure(function () {
            \Illuminate\Support\Facades\Log::error('scheduler: falló kpi-diario ' . now());
        });

        // ── Alertas: verificar cada hora ────────────────────────────────
        $schedule->call(function () {
            app(AlertaService::class)->ejecutarTodasLasAlertas();
        })
        ->hourly()
        ->name('alertas-sistema')
        ->withoutOverlapping()
        ->onFailure(function () {
            \Illuminate\Support\Facades\Log::error('scheduler: falló alertas-sistema ' . now());
        });

        // ── Generar OTs automáticas desde planes vencidos: cada 6h ─────
        $schedule->call(function () {
            $planes = \App\Models\PlanMantenimiento::with(['equipo', 'tareas'])
                ->where('activo', true)
                ->get()
                ->filter(fn($p) => $p->estadoVencimiento() === 'VENCIDO');

            foreach ($planes as $plan) {
                // Solo generar si no hay ya una OT abierta de este plan
                $otExistente = \App\Models\OrdenTrabajo::where('plan_mantenimiento_id', $plan->id)
                    ->whereIn('estado', ['PENDIENTE', 'EN_PROCESO'])
                    ->exists();

                if (!$otExistente) {
                    $plan->generarOrdenTrabajo(
                        null,    // creado_por: sistema
                        null,    // asignado_a: sin asignar
                        null     // programado_en: inmediato
                    );
                    \Illuminate\Support\Facades\Log::info("OT auto-generada para plan: {$plan->nombre} (equipo: {$plan->equipo?->nombre})");
                }
            }
        })
        ->everySixHours()
        ->name('generar-ot-automaticas')
        ->withoutOverlapping();

        // ── Limpiar notificaciones leídas con más de 30 días ───────────
        $schedule->call(function () {
            \App\Models\Notificacion::where('leida', true)
                ->where('leida_en', '<', now()->subDays(30))
                ->delete();
        })
        ->weekly()
        ->name('limpiar-notificaciones')
        ->withoutOverlapping();

        // ── Log de salud del sistema (diario) ───────────────────────────
        $schedule->call(function () {
            \Illuminate\Support\Facades\Log::info('SIM Health Check ' . now()->toDateTimeString(), [
                'equipos_operativos' => \App\Models\Equipo::where('estado', 'OPERATIVO')->count(),
                'fallas_abiertas'    => \App\Models\ReporteFalla::where('estado', 'ABIERTA')->count(),
                'ot_pendientes'      => \App\Models\OrdenTrabajo::where('estado', 'PENDIENTE')->count(),
                'stock_critico'      => \App\Models\Repuesto::whereRaw('stock_actual <= stock_minimo')->count(),
            ]);
        })
        ->dailyAt('07:00')
        ->name('health-check');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
