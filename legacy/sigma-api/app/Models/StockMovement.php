<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'movimientos_inventario';
    public $timestamps = false;
    const CREATED_AT = 'created_at';
    protected $fillable = [
        'spare_part_id',
        'warehouse_id',
        'type',
        'quantity',
        'unit_cost',
        'total_cost',
        'balance',
        'reference_type',
        'reference_id',
        'notes',
        'user_id',
    ];
    protected $casts = [
        'quantity' => 'float',
        'unit_cost' => 'float',
        'total_cost' => 'float',
        'balance' => 'float',
    ];

    public function sparePart()
    {
        return $this->belongsTo(SparePart::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
