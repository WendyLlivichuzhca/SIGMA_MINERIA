<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $table = 'items_orden_compra';
    public $timestamps = false;
    protected $fillable = ['order_id', 'spare_part_id', 'description', 'quantity', 'unit_measure', 'unit_price', 'total_price', 'received_qty', 'notes'];
    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'float',
        'total_price' => 'float',
        'received_qty' => 'float',
    ];

    public function order()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
