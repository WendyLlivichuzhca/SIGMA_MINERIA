<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ReporteFalla extends Model
{
    protected $table = 'reportes_fallas';

    protected $fillable = [
        'codigo', 'equipo_id', 'reportado_por_id', 'asignado_a_id',
        'ubicacion_id', 'titulo', 'descripcion', 'tipo_falla',
        'prioridad', 'estado', 'horas_inactividad', 'impacto_produccion',
        'fotos', 'detectado_en', 'resuelto_en', 'causa_raiz',
        'accion_correctiva', 'sincronizado',
    ];

    protected $casts = [
        'detectado_en' => 'datetime',
        'resuelto_en'  => 'datetime',
        'creado_en'    => 'datetime',
        'actualizado_en' => 'datetime',
        'sincronizado' => 'boolean',
        'horas_inactividad' => 'decimal:2',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    const TIPOS = ['MECANICA', 'ELECTRICA', 'HIDRAULICA', 'NEUMATICA', 'ESTRUCTURAL', 'OTRO'];
    const PRIORIDADES = ['BAJA', 'MEDIA', 'ALTA', 'CRITICA'];
    const ESTADOS = ['ABIERTA', 'EN_PROCESO', 'RESUELTA', 'CERRADA', 'CANCELADA'];
    const IMPACTOS = ['NINGUNO', 'PARCIAL', 'TOTAL'];

    // ─── Boot: auto-generar código ─────────────────────────────────
    protected static function booted(): void
    {
        static::creating(function (ReporteFalla $falla) {
            if (!$falla->codigo) {
                $ultimo = static::max('id') ?? 0;
                $falla->codigo = 'FAL-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    // ─── Relaciones ───────────────────────────────────────────────
    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function reportadoPor()
    {
        return $this->belongsTo(Usuario::class, 'reportado_por_id');
    }

    public function asignadoA()
    {
        return $this->belongsTo(Usuario::class, 'asignado_a_id');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function ordenTrabajo()
    {
        return $this->hasOne(OrdenTrabajo::class, 'reporte_falla_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────
    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', ['ABIERTA', 'EN_PROCESO']);
    }

    public function scopeCriticas(Builder $query): Builder
    {
        return $query->where('prioridad', 'CRITICA');
    }

    public function scopeSinAsignar(Builder $query): Builder
    {
        return $query->whereNull('asignado_a_id')->where('estado', 'ABIERTA');
    }

    public function scopePendientesSync(Builder $query): Builder
    {
        return $query->where('sincronizado', false);
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function fotosArray(): array
    {
        if (!$this->fotos) return [];
        $decoded = json_decode($this->fotos, true);
        return is_array($decoded) ? $decoded : [$this->fotos];
    }

    public function tiempoAbierta(): string
    {
        return $this->detectado_en->diffForHumans();
    }

    public function estaVencida(): bool
    {
        $limites = [
            'CRITICA' => 2,
            'ALTA'    => 8,
            'MEDIA'   => 24,
            'BAJA'    => 72,
        ];
        $limite = $limites[$this->prioridad] ?? 72;
        return $this->detectado_en->diffInHours(now()) > $limite
            && in_array($this->estado, ['ABIERTA', 'EN_PROCESO']);
    }

    public function colorPrioridad(): string
    {
        return match($this->prioridad) {
            'CRITICA' => 'red',
            'ALTA'    => 'orange',
            'MEDIA'   => 'yellow',
            'BAJA'    => 'gray',
            default   => 'gray',
        };
    }

    public function colorEstado(): string
    {
        return match($this->estado) {
            'ABIERTA'    => 'blue',
            'EN_PROCESO' => 'orange',
            'RESUELTA'   => 'green',
            'CERRADA'    => 'gray',
            'CANCELADA'  => 'gray',
            default      => 'gray',
        };
    }
}
