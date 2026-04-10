<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    protected $table = 'items_solicitud';
    public $timestamps = false;
    protected $fillable = ['request_id', 'spare_part_id', 'description', 'quantity', 'unit_measure', 'estimated_cost', 'notes'];
    protected $casts = ['quantity' => 'float', 'estimated_cost' => 'float'];

    public function request()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }
}
