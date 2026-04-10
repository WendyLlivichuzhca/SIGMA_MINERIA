<?php

namespace App\Services;

use App\Models\Equipo;
use App\Models\Repuesto;
use App\Models\ReporteFalla;
use App\Models\PlanMantenimiento;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\Log;

/**
 * AlertaService — Genera notificaciones automáticas
 *
 * Se llama desde el scheduler (app/Console/Kernel.php).
 * Verifica condiciones y crea registros en la tabla `notificaciones`.
 */
class AlertaService
{
    /**
     * Ejecutar todas las verificaciones de alertas.
     * Llamado diariamente por el cron job.
     */
    public function ejecutarTodasLasAlertas(): void
    {
        Log::info('AlertaService: iniciando verificaciones ' . now()->toDateTimeString());

        $this->alertarStockBajo();
        $this->alertarMantenimientoVencido();
        $this->alertarMantenimientoProximo();
        $this->alertarFallasVencidas();

        Log::info('AlertaService: verificaciones completadas');
    }

    /**
     * 1. Alertas de stock bajo o agotado en repuestos críticos.
     */
    public function alertarStockBajo(): void
    {
        $repuestos = Repuesto::whereRaw('stock_actual <= stock_minimo')
            ->where('activo', true)
            ->get();

        if ($repuestos->isEmpty()) return;

        $bodegueros = $this->usuariosPorRol(['Admin', 'Supervisor', 'Bodeguero']);
        $compradores = $this->usuariosPorRol(['Compras']);
        $destinatarios = $bodegueros->merge($compradores)->unique();

        foreach ($repuestos as $repuesto) {
            $tipo = $repuesto->stock_actual == 0 ? 'STOCK_AGOTADO' : 'STOCK_BAJO';
            $titulo = $repuesto->stock_actual == 0
                ? "⚠ Stock AGOTADO: {$repuesto->nombre}"
                : "Stock bajo mínimo: {$repuesto->nombre}";
            $mensaje = "Stock actual: {$repuesto->stock_actual} {$repuesto->unidad_medida} · Mínimo: {$repuesto->stock_minimo}";

            foreach ($destinatarios as $userId) {
                // No duplicar: verificar si ya existe notificación no leída hoy
                $yaExiste = Notificacion::where('usuario_id', $userId)
                    ->where('tipo', $tipo)
                    ->where('referencia_id', $repuesto->id)
                    ->whereDate('created_at', today())
                    ->exists();

                if (!$yaExiste) {
                    Notificacion::create([
                        'usuario_id'      => $userId,
                        'tipo'            => $tipo,
                        'titulo'          => $titulo,
                        'mensaje'         => $mensaje,
                        'tipo_referencia' => 'repuestos',
                        'referencia_id'   => $repuesto->id,
                    ]);
                }
            }
        }
    }

    /**
     * 2. Alertas de planes de mantenimiento VENCIDOS.
     */
    public function alertarMantenimientoVencido(): void
    {
        $planes = PlanMantenimiento::with('equipo:id,nombre,codigo_interno')
            ->where('activo', true)
            ->get()
            ->filter(fn($p) => $p->estadoVencimiento() === 'VENCIDO');

        if ($planes->isEmpty()) return;

        $destinatarios = $this->usuariosPorRol(['Admin', 'Supervisor']);

        foreach ($planes as $plan) {
            foreach ($destinatarios as $userId) {
                $yaExiste = Notificacion::where('usuario_id', $userId)
                    ->where('tipo', 'MANTENIMIENTO_VENCIDO')
                    ->where('referencia_id', $plan->id)
                    ->whereDate('created_at', today())
                    ->exists();

                if (!$yaExiste) {
                    Notificacion::create([
                        'usuario_id'      => $userId,
                        'tipo'            => 'MANTENIMIENTO_VENCIDO',
                        'titulo'          => "Mantenimiento VENCIDO: {$plan->equipo?->nombre}",
                        'mensaje'         => "{$plan->nombre} · Próxima ejecución: " . ($plan->proxima_ejecucion?->toDateString() ?? 'N/A'),
                        'tipo_referencia' => 'planes_mantenimiento',
                        'referencia_id'   => $plan->id,
                    ]);
                }
            }
        }
    }

    /**
     * 3. Alertas de planes de mantenimiento PRÓXIMOS (dentro de 7 días o 50h).
     */
    public function alertarMantenimientoProximo(): void
    {
        $planes = PlanMantenimiento::with('equipo:id,nombre')
            ->where('activo', true)
            ->get()
            ->filter(fn($p) => $p->estadoVencimiento() === 'PROXIMO');

        if ($planes->isEmpty()) return;

        $destinatarios = $this->usuariosPorRol(['Admin', 'Supervisor']);

        foreach ($planes as $plan) {
            foreach ($destinatarios as $userId) {
                $yaExiste = Notificacion::where('usuario_id', $userId)
                    ->where('tipo', 'MANTENIMIENTO_PROXIMO')
                    ->where('referencia_id', $plan->id)
                    ->whereDate('created_at', today())
                    ->exists();

                if (!$yaExiste) {
                    Notificacion::create([
                        'usuario_id'      => $userId,
                        'tipo'            => 'MANTENIMIENTO_PROXIMO',
                        'titulo'          => "Mantenimiento próximo: {$plan->equipo?->nombre}",
                        'mensaje'         => "{$plan->nombre} · Programado: " . ($plan->proxima_ejecucion?->toDateString() ?? 'N/A'),
                        'tipo_referencia' => 'planes_mantenimiento',
                        'referencia_id'   => $plan->id,
                    ]);
                }
            }
        }
    }

    /**
     * 4. Alertas de fallas VENCIDAS (superaron tiempo de atención según prioridad).
     */
    public function alertarFallasVencidas(): void
    {
        $fallas = ReporteFalla::with(['equipo:id,nombre', 'asignadoA:id,nombre'])
            ->whereIn('estado', ['ABIERTA', 'EN_PROCESO'])
            ->get()
            ->filter(fn($f) => $f->estaVencida());

        if ($fallas->isEmpty()) return;

        $supervisores = $this->usuariosPorRol(['Admin', 'Supervisor']);

        foreach ($fallas as $falla) {
            foreach ($supervisores as $userId) {
                $yaExiste = Notificacion::where('usuario_id', $userId)
                    ->where('tipo', 'FALLA_VENCIDA')
                    ->where('referencia_id', $falla->id)
                    ->whereDate('created_at', today())
                    ->exists();

                if (!$yaExiste) {
                    Notificacion::create([
                        'usuario_id'      => $userId,
                        'tipo'            => 'FALLA_VENCIDA',
                        'titulo'          => "Falla {$falla->prioridad} VENCIDA: {$falla->equipo?->nombre}",
                        'mensaje'         => "{$falla->titulo} · Sin resolver hace: " . $falla->detectado_en?->diffForHumans(),
                        'tipo_referencia' => 'reportes_fallas',
                        'referencia_id'   => $falla->id,
                    ]);
                }
            }
        }
    }

    // ─── Helper: IDs de usuarios por rol ─────────────────────────────────
    private function usuariosPorRol(array $roles): \Illuminate\Support\Collection
    {
        return Usuario::whereHas('rol', fn($q) => $q->whereIn('nombre', $roles))
            ->where('activo', true)
            ->pluck('id');
    }
}
