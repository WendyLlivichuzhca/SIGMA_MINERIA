<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'proveedores';
    protected $fillable = ['name', 'ruc', 'contact_name', 'phone', 'email', 'address', 'category', 'rating', 'is_active', 'notes'];
    protected $casts = ['is_active' => 'boolean', 'rating' => 'integer'];

    public function spareParts()
    {
        return $this->hasMany(SparePart::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
