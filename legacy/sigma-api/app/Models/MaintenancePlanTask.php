<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaintenancePlanTask extends Model
{
    protected $table = 'tareas_mantenimiento';
    public $timestamps = false;
    protected $fillable = ['plan_id', 'task', 'description', 'estimated_minutes', 'spare_part_id', 'spare_part_qty', 'order'];
    protected $casts = ['estimated_minutes' => 'integer', 'spare_part_qty' => 'float'];

    public function plan()
    {
        return $this->belongsTo(MaintenancePlan::class);
    }

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
