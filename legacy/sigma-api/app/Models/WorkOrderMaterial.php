<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrderMaterial extends Model
{
    protected $table = 'materiales_ot';
    public $timestamps = false;
    protected $fillable = ['work_order_id', 'spare_part_id', 'description', 'quantity', 'unit_cost', 'total_cost', 'from_stock'];
    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
        'total_cost' => 'float',
        'from_stock' => 'boolean',
    ];

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
