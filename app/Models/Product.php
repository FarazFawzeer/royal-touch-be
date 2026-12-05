<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'brand_id', 'category_id', 'variant_label', 'short_description', 'description',
        'image', 'is_active', 'show_on_website', 'is_featured', 'track_expiry',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_on_website' => 'boolean',
        'is_featured' => 'boolean',
        'track_expiry' => 'boolean',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->variants->sum('stock_qty');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->image ? asset($this->image) : asset('images/placeholder-product.svg');
    }

    /** Products the customer website may show: active, published, with stock. */
    public function scopeAvailableOnline($query)
    {
        return $query->where('is_active', true)
            ->where('show_on_website', true)
            ->whereHas('variants', fn ($q) => $q->where('is_active', true)->where('stock_qty', '>', 0));
    }
}
