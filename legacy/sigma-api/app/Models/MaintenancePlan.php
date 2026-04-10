<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenancePlan extends Model
{
    protected $table = 'planes_mantenimiento';
    protected $fillable = [
        'name',
        'asset_id',
        'category_id',
        'type',
        'interval_hours',
        'interval_km',
        'interval_days',
        'description',
        'estimated_hours',
        'is_active',
        'last_executed_at',
        'next_due_at',
        'next_due_horometer',
        'next_due_km',
        'created_by',
    ];
    protected $casts = [
        'is_active' => 'boolean',
        'last_executed_at' => 'datetime',
        'next_due_at' => 'datetime',
        'interval_hours' => 'float',
        'interval_km' => 'float',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function tasks()
    {
        return $this->hasMany(MaintenancePlanTask::class, 'plan_id');
    }

    public function workOrders()
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
