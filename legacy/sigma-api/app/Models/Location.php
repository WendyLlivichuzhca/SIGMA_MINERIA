<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $table = 'ubicaciones';
    public $timestamps = false;
    protected $fillable = ['name', 'code', 'type', 'description', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
