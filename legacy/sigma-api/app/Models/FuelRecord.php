<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelRecord extends Model
{
    protected $table = 'registros_combustible';
    protected $fillable = [
        'asset_id',
        'operator_id',
        'date',
        'shift',
        'fuel_type',
        'gallons',
        'unit_price',
        'total_cost',
        'horometer',
        'odometer',
        'expected_gallons',
        'variance',
        'supplier',
        'invoice_number',
        'notes',
        'synced',
    ];
    protected $casts = [
        'date' => 'date',
        'synced' => 'boolean',
        'gallons' => 'float',
        'unit_price' => 'float',
        'total_cost' => 'float',
        'horometer' => 'float',
        'odometer' => 'float',
        'expected_gallons' => 'float',
        'variance' => 'float',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
