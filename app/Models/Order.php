<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const SOURCES = [
        'website' => 'Website', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook',
        'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'phone' => 'Phone call',
    ];

    public const STATUSES = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'packed' => 'Packed', 'dispatched' => 'Dispatched',
        'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'returned' => 'Returned',
    ];

    public const STATUS_COLORS = [
        'pending' => 'warning', 'confirmed' => 'info', 'packed' => 'primary', 'dispatched' => 'secondary',
        'delivered' => 'success', 'cancelled' => 'danger', 'returned' => 'dark',
    ];

    /** Statuses in which the ordered stock is held out of inventory. */
    public const STOCK_HELD = ['confirmed', 'packed', 'dispatched', 'delivered'];

    public const PAYMENT_METHODS = ['cod' => 'Cash on delivery', 'bank_transfer' => 'Bank transfer', 'card' => 'Card', 'cash' => 'Cash'];

    protected $fillable = [
        'order_no', 'source', 'customer_id', 'customer_name', 'customer_phone', 'customer_email', 'shipping_address',
        'city', 'status', 'payment_method', 'payment_status', 'subtotal', 'discount', 'delivery_fee', 'total',
        'courier', 'tracking_no', 'cod_received', 'cod_received_at', 'stock_deducted', 'customer_note',
        'internal_note', 'created_by', 'delivered_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'total' => 'decimal:2',
        'cod_received' => 'decimal:2', 'cod_received_at' => 'datetime', 'delivered_at' => 'datetime',
        'stock_deducted' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function logs()
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }
}
