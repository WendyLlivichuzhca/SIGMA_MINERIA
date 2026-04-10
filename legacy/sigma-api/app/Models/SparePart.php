<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SparePart extends Model
{
    protected $table = 'repuestos';
    protected $fillable = [
        'part_number',
        'name',
        'description',
        'category',
        'brand',
        'supplier_id',
        'unit_measure',
        'min_stock',
        'max_stock',
        'stock_current',
        'is_critical',
        'unit_cost',
        'photo',
    ];
    protected $casts = [
        'min_stock' => 'float',
        'max_stock' => 'float',
        'stock_current' => 'float',
        'unit_cost' => 'float',
        'is_critical' => 'boolean',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stock()
    {
        return $this->hasMany(Stock::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function workOrderMaterials()
    {
        return $this->hasMany(WorkOrderMaterial::class);
    }

    public function consumptions()
    {
        return $this->hasMany(SparePartConsumption::class);
    }

    public function isBelowMinStock(): bool
    {
        return $this->stock_current <= $this->min_stock;
    }
}
