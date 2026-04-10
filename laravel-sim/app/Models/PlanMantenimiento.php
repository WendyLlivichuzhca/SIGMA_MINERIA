<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class PlanMantenimiento extends Model
{
    protected $table = 'planes_mantenimiento';

    protected $fillable = [
        'nombre', 'equipo_id', 'categoria_id', 'tipo',
        'intervalo_horas', 'intervalo_km', 'intervalo_dias',
        'descripcion', 'horas_estimadas', 'activo',
        'ultima_ejecucion', 'proximo_vencimiento',
        'proximo_horometro', 'proximo_km',
        'creado_por_id', 'actualizado_por_id',
    ];

    protected $casts = [
        'activo'               => 'boolean',
        'ultima_ejecucion'     => 'datetime',
        'proximo_vencimiento'  => 'datetime',
        'creado_en'            => 'datetime',
        'actualizado_en'       => 'datetime',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    const TIPOS = ['HORAS', 'KILOMETRAJE', 'CALENDARIO', 'MIXTO'];

    // ─── Relaciones ───────────────────────────────────────────────
    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function categoria()
    {
        return $this->belongsTo(CategoriaEquipo::class, 'categoria_id');
    }

    public function tareas()
    {
        return $this->hasMany(TareaPlanMantenimiento::class, 'plan_id')->orderBy('orden');
    }

    public function ordenesTrabajo()
    {
        return $this->hasMany(OrdenTrabajo::class, 'plan_mantenimiento_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function estadoVencimiento(): string
    {
        $equipo = $this->equipo;

        if ($this->tipo === 'HORAS' && $equipo) {
            $horas = ($equipo->horometro_ultimo_servicio + $this->intervalo_horas) - $equipo->horometro_actual;
            if ($horas < 0) return 'VENCIDO';
            if ($horas <= 24) return 'CRITICO';
            if ($horas <= 72) return 'PROXIMO';
            return 'AL_DIA';
        }

        if ($this->proximo_vencimiento) {
            $dias = now()->diffInDays($this->proximo_vencimiento, false);
            if ($dias < 0) return 'VENCIDO';
            if ($dias <= 1) return 'CRITICO';
            if ($dias <= 3) return 'PROXIMO';
            return 'AL_DIA';
        }

        return 'SIN_DATOS';
    }

    public function colorEstado(): string
    {
        return match($this->estadoVencimiento()) {
            'VENCIDO'   => 'red',
            'CRITICO'   => 'red',
            'PROXIMO'   => 'orange',
            'AL_DIA'    => 'green',
            default     => 'gray',
        };
    }

    // Genera una nueva OT cuando se ejecuta este plan
    public function generarOrdenTrabajo(int $creadoPorId): OrdenTrabajo
    {
        $ot = OrdenTrabajo::create([
            'equipo_id'             => $this->equipo_id,
            'plan_mantenimiento_id' => $this->id,
            'tipo'                  => 'PREVENTIVO',
            'prioridad'             => 'MEDIA',
            'titulo'                => $this->nombre,
            'descripcion'           => $this->descripcion,
            'horas_estimadas'       => $this->horas_estimadas,
            'creado_por_id'         => $creadoPorId,
        ]);

        // Copiar tareas del plan al checklist de la OT
        foreach ($this->tareas as $tarea) {
            ChecklistOrdenTrabajo::create([
                'orden_trabajo_id' => $ot->id,
                'tarea'            => $tarea->tarea,
                'notas'            => $tarea->descripcion,
                'orden'            => $tarea->orden,
            ]);
        }

        // Actualizar fecha de última ejecución
        $this->update(['ultima_ejecucion' => now()]);

        return $ot;
    }
}
