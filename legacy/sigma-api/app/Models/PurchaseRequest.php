<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    protected $table = 'solicitudes_compra';
    protected $fillable = [
        'code',
        'requested_by',
        'approved_by',
        'work_order_id',
        'status',
        'priority',
        'notes',
        'approved_at',
        'needed_by',
    ];
    protected $casts = ['approved_at' => 'datetime', 'needed_by' => 'date'];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequestItem::class, 'request_id');
    }

    public function purchaseOrder()
    {
        return $this->hasOne(PurchaseOrder::class, 'request_id');
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->code) {
                $year = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $model->code = 'SC-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
