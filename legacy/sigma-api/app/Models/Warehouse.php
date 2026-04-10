<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $table = 'bodegas';
    public $timestamps = false;
    protected $fillable = ['name', 'code', 'location_id', 'manager_id', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function stock()
    {
        return $this->hasMany(Stock::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
