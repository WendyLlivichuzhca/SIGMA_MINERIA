<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    protected $table = 'ordenes_trabajo';
    protected $fillable = [
        'code',
        'asset_id',
        'failure_report_id',
        'maintenance_plan_id',
        'type',
        'priority',
        'status',
        'title',
        'description',
        'assigned_to',
        'created_by',
        'location_id',
        'scheduled_at',
        'started_at',
        'completed_at',
        'estimated_hours',
        'actual_hours',
        'downtime_hours',
        'labor_cost',
        'materials_cost',
        'total_cost',
        'root_cause',
        'notes',
    ];
    protected $casts = [
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'estimated_hours' => 'float',
        'actual_hours' => 'float',
        'downtime_hours' => 'float',
        'labor_cost' => 'float',
        'materials_cost' => 'float',
        'total_cost' => 'float',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function failureReport()
    {
        return $this->belongsTo(FailureReport::class);
    }

    public function maintenancePlan()
    {
        return $this->belongsTo(MaintenancePlan::class);
    }

    public function checklists()
    {
        return $this->hasMany(WorkOrderChecklist::class);
    }

    public function materials()
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->code) {
                $year = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $model->code = 'OT-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
