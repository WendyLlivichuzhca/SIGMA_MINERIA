<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $table = 'ordenes_compra';
    protected $fillable = [
        'code',
        'request_id',
        'supplier_id',
        'created_by',
        'status',
        'subtotal',
        'tax',
        'total',
        'currency',
        'payment_terms',
        'delivery_date',
        'received_at',
        'notes',
        'invoice_number',
    ];
    protected $casts = [
        'subtotal' => 'float',
        'tax' => 'float',
        'total' => 'float',
        'delivery_date' => 'date',
        'received_at' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function request()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'order_id');
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->code) {
                $year = now()->year;
                $count = self::whereYear('created_at', $year)->count() + 1;
                $model->code = 'OC-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
