<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Equipo extends Model
{
    protected $table = 'equipos';

    protected $fillable = [
        'codigo_interno', 'nombre', 'categoria_id', 'ubicacion_id',
        'marca', 'modelo', 'anio', 'numero_serie', 'serie_motor',
        'estado', 'criticidad', 'fecha_adquisicion', 'costo_adquisicion',
        'intervalo_mantenimiento_horas', 'intervalo_mantenimiento_km',
        'foto', 'observaciones', 'horometro_actual', 'odometro_actual',
        'horometro_ultimo_servicio', 'creado_por_id', 'actualizado_por_id',
    ];

    protected $casts = [
        'fecha_adquisicion' => 'date',
        'horometro_actual' => 'decimal:2',
        'odometro_actual' => 'decimal:2',
        'horometro_ultimo_servicio' => 'decimal:2',
        'costo_adquisicion' => 'decimal:2',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    // ─── Enums ────────────────────────────────────────────────────
    const ESTADOS = ['OPERATIVO', 'EN_MANTENIMIENTO', 'BAJA', 'STAND_BY'];
    const CRITICIDADES = ['BAJA', 'MEDIA', 'ALTA', 'CRITICA'];

    // ─── Relaciones ───────────────────────────────────────────────
    public function categoria()
    {
        return $this->belongsTo(CategoriaEquipo::class, 'categoria_id');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function fallas()
    {
        return $this->hasMany(ReporteFalla::class, 'equipo_id');
    }

    public function ordenesTrabajo()
    {
        return $this->hasMany(OrdenTrabajo::class, 'equipo_id');
    }

    public function planesMantenimiento()
    {
        return $this->hasMany(PlanMantenimiento::class, 'equipo_id');
    }

    public function registrosCombustible()
    {
        return $this->hasMany(RegistroCombustible::class, 'equipo_id');
    }

    public function reportesDiarios()
    {
        return $this->hasMany(ReporteDiario::class, 'equipo_id');
    }

    public function neumaticos()
    {
        return $this->hasMany(AsignacionNeumatico::class, 'equipo_id');
    }

    public function documentos()
    {
        return $this->hasMany(Documento::class, 'equipo_id');
    }

    public function kpis()
    {
        return $this->hasMany(KpiDiario::class, 'equipo_id');
    }

    public function creadoPor()
    {
        return $this->belongsTo(Usuario::class, 'creado_por_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────
    public function scopeOperativos(Builder $query): Builder
    {
        return $query->where('estado', 'OPERATIVO');
    }

    public function scopeCriticos(Builder $query): Builder
    {
        return $query->whereIn('criticidad', ['ALTA', 'CRITICA']);
    }

    public function scopeConMantenimientoProximo(Builder $query, int $horasAviso = 24): Builder
    {
        return $query->whereRaw(
            '(horometro_ultimo_servicio + intervalo_mantenimiento_horas - horometro_actual) <= ?',
            [$horasAviso]
        );
    }

    // ─── Helpers / Accessors ──────────────────────────────────────
    public function horasHastaMantenimiento(): ?float
    {
        if (!$this->intervalo_mantenimiento_horas) return null;
        return ($this->horometro_ultimo_servicio + $this->intervalo_mantenimiento_horas) - $this->horometro_actual;
    }

    public function kmHastaMantenimiento(): ?float
    {
        if (!$this->intervalo_mantenimiento_km) return null;
        return $this->intervalo_mantenimiento_km - $this->odometro_actual;
    }

    public function estadoMantenimiento(): string
    {
        $horas = $this->horasHastaMantenimiento();
        if ($horas === null) return 'SIN_PLAN';
        if ($horas < 0) return 'VENCIDO';
        if ($horas <= 24) return 'CRITICO';
        if ($horas <= 72) return 'PROXIMO';
        return 'AL_DIA';
    }

    public function fallaActiva(): ?ReporteFalla
    {
        return $this->fallas()->whereIn('estado', ['ABIERTA', 'EN_PROCESO'])->latest('detectado_en')->first();
    }

    public function disponibilidadMes(): float
    {
        $horas = $this->kpis()
            ->where('fecha', '>=', now()->startOfMonth())
            ->sum('horas_productivas');
        $total = now()->diffInHours(now()->startOfMonth());
        return $total > 0 ? round(($horas / $total) * 100, 2) : 0;
    }

    public function getFotoUrlAttribute(): string
    {
        return $this->foto
            ? asset('storage/' . $this->foto)
            : asset('images/equipo-default.png');
    }

    // ─── Colores para UI ──────────────────────────────────────────
    public function colorEstado(): string
    {
        return match($this->estado) {
            'OPERATIVO'        => 'green',
            'EN_MANTENIMIENTO' => 'orange',
            'STAND_BY'         => 'gray',
            'BAJA'             => 'red',
            default            => 'gray',
        };
    }

    public function colorCriticidad(): string
    {
        return match($this->criticidad) {
            'CRITICA' => 'red',
            'ALTA'    => 'orange',
            'MEDIA'   => 'yellow',
            'BAJA'    => 'green',
            default   => 'gray',
        };
    }
}
