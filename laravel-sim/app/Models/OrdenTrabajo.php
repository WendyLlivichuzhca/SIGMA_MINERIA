<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class OrdenTrabajo extends Model
{
    protected $table = 'ordenes_trabajo';

    protected $fillable = [
        'codigo', 'equipo_id', 'reporte_falla_id', 'plan_mantenimiento_id',
        'tipo', 'prioridad', 'estado', 'titulo', 'descripcion',
        'asignado_a_id', 'creado_por_id', 'actualizado_por_id', 'ubicacion_id',
        'programado_en', 'iniciado_en', 'completado_en',
        'horas_estimadas', 'horas_reales', 'horas_inactividad',
        'costo_mano_obra', 'costo_materiales', 'costo_total',
        'causa_raiz', 'notas', 'sincronizado',
    ];

    protected $casts = [
        'programado_en'   => 'datetime',
        'iniciado_en'     => 'datetime',
        'completado_en'   => 'datetime',
        'creado_en'       => 'datetime',
        'actualizado_en'  => 'datetime',
        'sincronizado'    => 'boolean',
        'horas_estimadas' => 'decimal:2',
        'horas_reales'    => 'decimal:2',
        'costo_total'     => 'decimal:2',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    const TIPOS = ['PREVENTIVO', 'CORRECTIVO', 'PREDICTIVO', 'MEJORA'];
    const PRIORIDADES = ['BAJA', 'MEDIA', 'ALTA', 'CRITICA'];
    const ESTADOS = ['PENDIENTE', 'EN_PROCESO', 'PAUSADA', 'COMPLETADA', 'CANCELADA'];

    // ─── Boot: auto-generar código ─────────────────────────────────
    protected static function booted(): void
    {
        static::creating(function (OrdenTrabajo $ot) {
            if (!$ot->codigo) {
                $ultimo = static::max('id') ?? 0;
                $ot->codigo = 'OT-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
            }
        });

        // Al completar, calcular costos y actualizar falla relacionada
        static::updated(function (OrdenTrabajo $ot) {
            if ($ot->isDirty('estado') && $ot->estado === 'COMPLETADA') {
                $ot->calcularCostoTotal();
                // Marcar falla como resuelta
                if ($ot->reporte_falla_id) {
                    ReporteFalla::where('id', $ot->reporte_falla_id)
                        ->update(['estado' => 'RESUELTA', 'resuelto_en' => now()]);
                }
                // Actualizar horómetro de último servicio en equipo
                if ($ot->tipo === 'PREVENTIVO') {
                    Equipo::where('id', $ot->equipo_id)->update([
                        'horometro_ultimo_servicio' => Equipo::find($ot->equipo_id)->horometro_actual,
                    ]);
                }
            }
        });
    }

    // ─── Relaciones ───────────────────────────────────────────────
    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function reporteFalla()
    {
        return $this->belongsTo(ReporteFalla::class, 'reporte_falla_id');
    }

    public function planMantenimiento()
    {
        return $this->belongsTo(PlanMantenimiento::class, 'plan_mantenimiento_id');
    }

    public function asignadoA()
    {
        return $this->belongsTo(Usuario::class, 'asignado_a_id');
    }

    public function creadoPor()
    {
        return $this->belongsTo(Usuario::class, 'creado_por_id');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function materiales()
    {
        return $this->hasMany(MaterialOrdenTrabajo::class, 'orden_trabajo_id');
    }

    public function checklist()
    {
        return $this->hasMany(ChecklistOrdenTrabajo::class, 'orden_trabajo_id');
    }

    public function solicitudesCompra()
    {
        return $this->hasMany(SolicitudCompra::class, 'orden_trabajo_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', ['PENDIENTE', 'EN_PROCESO', 'PAUSADA']);
    }

    public function scopePorTecnico(Builder $query, int $usuarioId): Builder
    {
        return $query->where('asignado_a_id', $usuarioId);
    }

    public function scopeCriticas(Builder $query): Builder
    {
        return $query->where('prioridad', 'CRITICA');
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function calcularCostoTotal(): void
    {
        $costoMateriales = $this->materiales()->sum('costo_total');
        $this->update([
            'costo_materiales' => $costoMateriales,
            'costo_total' => $this->costo_mano_obra + $costoMateriales,
        ]);
    }

    public function porcentajeChecklist(): int
    {
        $total = $this->checklist()->count();
        if ($total === 0) return 0;
        $completados = $this->checklist()->where('completado', true)->count();
        return (int) round(($completados / $total) * 100);
    }

    public function puedeIniciar(): bool
    {
        return $this->estado === 'PENDIENTE';
    }

    public function puedeCompletar(): bool
    {
        return in_array($this->estado, ['EN_PROCESO', 'PAUSADA']);
    }

    public function colorEstado(): string
    {
        return match($this->estado) {
            'PENDIENTE'  => 'gray',
            'EN_PROCESO' => 'blue',
            'PAUSADA'    => 'yellow',
            'COMPLETADA' => 'green',
            'CANCELADA'  => 'red',
            default      => 'gray',
        };
    }
}
