<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    protected $fillable = ['product_variant_id', 'purchase_item_id', 'batch_no', 'expiry_date', 'qty_received', 'qty_remaining', 'unit_cost'];

    protected $casts = ['expiry_date' => 'date', 'unit_cost' => 'decimal:2'];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function scopeInStock($query)
    {
        return $query->where('qty_remaining', '>', 0);
    }

    /** Batches in stock that expire within $days (including already expired). */
    public function scopeExpiringWithin($query, int $days)
    {
        return $query->inStock()->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', now()->addDays($days));
    }
}
