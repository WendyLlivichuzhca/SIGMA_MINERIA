<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiDaily extends Model
{
    protected $table = 'kpi_diario';
    public $timestamps = false;
    const CREATED_AT = 'created_at';
    protected $fillable = [
        'date',
        'asset_id',
        'availability',
        'mtbf',
        'mttr',
        'downtime_hours',
        'productive_hours',
        'fuel_consumed',
        'fuel_cost',
        'maintenance_cost',
        'work_orders_open',
        'work_orders_closed',
        'failures_reported',
    ];
    protected $casts = [
        'date' => 'date',
        'availability' => 'float',
        'mtbf' => 'float',
        'mttr' => 'float',
        'downtime_hours' => 'float',
        'productive_hours' => 'float',
        'fuel_consumed' => 'float',
        'fuel_cost' => 'float',
        'maintenance_cost' => 'float',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
