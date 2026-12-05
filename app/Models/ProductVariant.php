<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id', 'name', 'sku', 'barcode', 'retail_price', 'wholesale_price', 'cost_price',
        'stock_qty', 'low_stock_threshold', 'image', 'is_active',
    ];

    protected $casts = [
        'retail_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'stock_qty' => 'integer',
        'low_stock_threshold' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function batches()
    {
        return $this->hasMany(StockBatch::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getFullNameAttribute(): string
    {
        $product = $this->product?->name ?? '';

        return $this->name && $this->name !== 'Standard' ? "{$product} - {$this->name}" : $product;
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock_qty <= $this->low_stock_threshold;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock_qty', '<=', 'low_stock_threshold');
    }

    /** Lightweight array used by the POS / order / invoice item pickers. */
    public function toPickerArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'retail_price' => (float) $this->retail_price,
            'wholesale_price' => (float) $this->wholesale_price,
            'cost_price' => (float) $this->cost_price,
            'stock' => $this->stock_qty,
        ];
    }
}
