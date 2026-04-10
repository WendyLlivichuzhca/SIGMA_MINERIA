<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre_usuario',
        'nombre',
        'email',
        'telefono',
        'cargo',
        'foto',
        'password',
        'rol_id',
        'activo',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'activo' => 'boolean',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    // ─── Relaciones ───────────────────────────────────────────────
    public function rol()
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function fallaReportadas()
    {
        return $this->hasMany(ReporteFalla::class, 'reportado_por_id');
    }

    public function ordenesTrabajo()
    {
        return $this->hasMany(OrdenTrabajo::class, 'asignado_a_id');
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'usuario_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function esAdmin(): bool
    {
        return $this->rol?->nombre === 'Admin';
    }

    public function esSupervisor(): bool
    {
        return in_array($this->rol?->nombre, ['Admin', 'Supervisor']);
    }

    public function esOperador(): bool
    {
        return $this->rol?->nombre === 'Operador';
    }

    public function esmecanico(): bool
    {
        return $this->rol?->nombre === 'Mecanico';
    }

    public function notificacionesSinLeer()
    {
        return $this->notificaciones()->where('leido', false)->count();
    }

    // Verifica credenciales para login
    public function getAuthIdentifierName(): string
    {
        return 'nombre_usuario'; // Login con nombre_usuario, no email
    }
}
