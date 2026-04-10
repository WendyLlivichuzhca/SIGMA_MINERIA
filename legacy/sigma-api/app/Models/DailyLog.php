<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyLog extends Model
{
    protected $table = 'partes_diarios';
    protected $fillable = [
        'asset_id',
        'operator_id',
        'shift_supervisor_id',
        'date',
        'shift',
        'start_horometer',
        'end_horometer',
        'start_km',
        'end_km',
        'fuel_gallons',
        'fuel_unit_price',
        'fuel_type',
        'incidents',
        'observations',
        'photos',
        'synced',
    ];
    protected $casts = [
        'date' => 'date',
        'synced' => 'boolean',
        'start_horometer' => 'float',
        'end_horometer' => 'float',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'shift_supervisor_id');
    }
}
