<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = ['name', 'contact_person', 'phone', 'email', 'address', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /** Amount the business still owes this supplier. */
    public function getBalanceDueAttribute(): float
    {
        return (float) $this->purchases()->sum('total') - (float) $this->purchases()->sum('paid_amount');
    }
}
