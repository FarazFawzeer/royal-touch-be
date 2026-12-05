<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = ['sale_no', 'customer_id', 'subtotal', 'discount', 'total', 'payment_method', 'amount_tendered', 'change_due', 'status', 'cashier_id'];

    protected $casts = [
        'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2',
        'amount_tendered' => 'decimal:2', 'change_due' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
