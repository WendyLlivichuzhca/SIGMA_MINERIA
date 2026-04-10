<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TireAssignment extends Model
{
    protected $table = 'asignaciones_neumatico';
    public $timestamps = false;
    protected $fillable = ['tire_id', 'asset_id', 'position', 'installed_at', 'installation_horometer', 'removed_at', 'removal_horometer'];
    protected $casts = [
        'installed_at' => 'date',
        'removed_at' => 'date',
        'installation_horometer' => 'float',
        'removal_horometer' => 'float',
    ];

    public function tire()
    {
        return $this->belongsTo(Tire::class);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
