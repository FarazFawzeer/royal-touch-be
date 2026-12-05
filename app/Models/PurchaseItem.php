<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = ['purchase_id', 'product_variant_id', 'quantity', 'unit_cost', 'batch_no', 'expiry_date', 'line_total'];

    protected $casts = ['expiry_date' => 'date', 'unit_cost' => 'decimal:2', 'line_total' => 'decimal:2'];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function batch()
    {
        return $this->hasOne(StockBatch::class);
    }
}
