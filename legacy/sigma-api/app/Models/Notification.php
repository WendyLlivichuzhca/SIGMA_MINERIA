<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notificaciones';
    public $timestamps = false;
    const CREATED_AT = 'created_at';
    protected $fillable = ['user_id', 'type', 'title', 'message', 'reference_type', 'reference_id', 'is_read', 'read_at'];
    protected $casts = ['is_read' => 'boolean', 'read_at' => 'datetime', 'created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
