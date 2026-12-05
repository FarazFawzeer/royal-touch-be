<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'type', 'business_name', 'phone', 'email', 'address', 'city', 'credit_limit', 'opening_balance', 'notes', 'is_active'];

    protected $casts = ['credit_limit' => 'decimal:2', 'opening_balance' => 'decimal:2', 'is_active' => 'boolean'];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function scopeWholesale($query)
    {
        return $query->where('type', 'wholesale');
    }

    /** Outstanding credit: opening balance + invoices (not void) - payments. */
    public function getBalanceAttribute(): float
    {
        $invoiced = (float) $this->invoices()->where('status', '!=', 'void')->sum('total');
        $paid = (float) $this->payments()->sum('amount');

        return round((float) $this->opening_balance + $invoiced - $paid, 2);
    }
}
