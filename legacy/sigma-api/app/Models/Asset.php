<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $table = 'equipos';
    protected $fillable = [
        'internal_code',
        'name',
        'category_id',
        'brand',
        'model',
        'year',
        'serial_number',
        'engine_serial',
        'status',
        'criticity',
        'current_horometer',
        'current_odometer',
        'last_service_horometer',
        'location_id',
        'acquisition_date',
        'acquisition_cost',
        'maintenance_interval_hours',
        'maintenance_interval_km',
        'photo',
        'observations',
    ];
    protected $casts = [
        'current_horometer' => 'float',
        'current_odometer' => 'float',
        'last_service_horometer' => 'float',
        'acquisition_cost' => 'float',
        'maintenance_interval_hours' => 'float',
        'maintenance_interval_km' => 'float',
    ];

    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function dailyLogs()
    {
        return $this->hasMany(DailyLog::class);
    }

    public function failureReports()
    {
        return $this->hasMany(FailureReport::class);
    }

    public function workOrders()
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function maintenancePlans()
    {
        return $this->hasMany(MaintenancePlan::class);
    }

    public function fuelRecords()
    {
        return $this->hasMany(FuelRecord::class);
    }

    public function tireAssignments()
    {
        return $this->hasMany(TireAssignment::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function sparePartConsumptions()
    {
        return $this->hasMany(SparePartConsumption::class);
    }
}
