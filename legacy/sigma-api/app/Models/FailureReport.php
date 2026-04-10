<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FailureReport extends Model
{
    protected $table = 'reportes_falla';
    protected $fillable = [
        'code',
        'asset_id',
        'reported_by',
        'assigned_to',
        'location_id',
        'title',
        'description',
        'failure_type',
        'priority',
        'status',
        'downtime_hours',
        'production_impact',
        'photos',
        'detected_at',
        'resolved_at',
        'root_cause',
        'corrective_action',
        'synced',
    ];
    protected $casts = [
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
        'downtime_hours' => 'float',
        'synced' => 'boolean',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function workOrder()
    {
        return $this->hasOne(WorkOrder::class, 'failure_report_id');
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->code) {
                $year = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $model->code = 'FALL-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
