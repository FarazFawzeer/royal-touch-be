<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUS_COLORS = ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success', 'void' => 'secondary'];

    protected $fillable = ['invoice_no', 'customer_id', 'invoice_date', 'due_date', 'subtotal', 'discount', 'total', 'paid_amount', 'status', 'notes', 'created_by'];

    protected $casts = [
        'invoice_date' => 'date', 'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2',
        'total' => 'decimal:2', 'paid_amount' => 'decimal:2',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getBalanceAttribute(): float
    {
        return $this->status === 'void' ? 0 : round((float) $this->total - (float) $this->paid_amount, 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->balance > 0 && $this->due_date && $this->due_date->isPast();
    }

    public function refreshPaymentStatus(): void
    {
        if ($this->status === 'void') {
            return;
        }
        $this->paid_amount = $this->payments()->sum('amount');
        $this->status = $this->paid_amount <= 0 ? 'unpaid' : ($this->paid_amount >= $this->total ? 'paid' : 'partial');
        $this->save();
    }
}
