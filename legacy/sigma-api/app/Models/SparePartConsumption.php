<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SparePartConsumption extends Model
{
    protected $table = 'consumos_repuestos';
    public $timestamps = false;
    const CREATED_AT = null;
    protected $fillable = ['spare_part_id', 'asset_id', 'work_order_id', 'quantity', 'unit_cost', 'total_cost', 'horometer_at', 'consumed_at'];
    protected $casts = ['quantity' => 'float', 'unit_cost' => 'float', 'total_cost' => 'float', 'consumed_at' => 'date'];

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
