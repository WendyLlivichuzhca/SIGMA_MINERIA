<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    protected $table = 'stock';
    public $timestamps = false;
    const UPDATED_AT = 'updated_at';
    protected $fillable = ['spare_part_id', 'warehouse_id', 'quantity', 'reserved'];
    protected $casts = ['quantity' => 'float', 'reserved' => 'float'];

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function available(): float
    {
        return max(0, $this->quantity - $this->reserved);
    }
}
