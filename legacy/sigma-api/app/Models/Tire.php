<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tire extends Model
{
    protected $table = 'neumaticos';
    protected $fillable = [
        'serial_number',
        'brand',
        'model',
        'size',
        'dot',
        'status',
        'purchase_date',
        'purchase_cost',
        'total_hours',
        'total_km',
        'retreads',
        'observations',
    ];
    protected $casts = [
        'purchase_date' => 'date',
        'purchase_cost' => 'float',
        'total_hours' => 'float',
        'total_km' => 'float',
        'retreads' => 'integer',
    ];

    public function assignments()
    {
        return $this->hasMany(TireAssignment::class);
    }

    public function currentAssignment()
    {
        return $this->hasOne(TireAssignment::class)->whereNull('removed_at');
    }
}
