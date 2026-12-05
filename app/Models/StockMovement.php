<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const TYPES = [
        'purchase' => 'Purchase',
        'purchase_void' => 'Purchase deleted',
        'pos_sale' => 'Shop sale',
        'pos_void' => 'Shop sale voided',
        'order' => 'Online order',
        'order_return' => 'Order cancelled / returned',
        'wholesale' => 'Wholesale invoice',
        'wholesale_void' => 'Wholesale invoice voided',
        'adjustment' => 'Manual adjustment',
    ];

    protected $fillable = ['product_variant_id', 'stock_batch_id', 'type', 'quantity', 'unit_cost', 'reference_type', 'reference_id', 'note', 'user_id'];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id')->withTrashed();
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }
}
