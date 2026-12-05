<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    public const METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card'];

    protected $fillable = ['customer_id', 'invoice_id', 'payment_date', 'amount', 'method', 'reference', 'notes', 'created_by'];

    protected $casts = ['payment_date' => 'date', 'amount' => 'decimal:2'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
