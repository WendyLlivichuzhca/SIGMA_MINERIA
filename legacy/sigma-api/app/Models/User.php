<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'username', 'name', 'email', 'password',
        'role_id', 'phone', 'position', 'photo', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ── Relaciones ──────────────────────────────────────────
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function dailyLogs()
    {
        return $this->hasMany(DailyLog::class, 'operator_id');
    }

    public function workOrders()
    {
        return $this->hasMany(WorkOrder::class, 'assigned_to');
    }

    public function failureReports()
    {
        return $this->hasMany(FailureReport::class, 'reported_by');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function fuelRecords()
    {
        return $this->hasMany(FuelRecord::class, 'operator_id');
    }

    // ── Helper ───────────────────────────────────────────────
    public function hasRole(string $roleName): bool
    {
        return optional($this->role)->name === $roleName;
    }
}
