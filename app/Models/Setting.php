<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'business_name' => 'Royal Touch Cosmetics',
        'business_phone' => '',
        'business_email' => '',
        'business_address' => '',
        'business_reg_no' => '',
        'business_website' => '',
        'signatory_name' => '',
        'whatsapp_number' => '',
        'currency_symbol' => 'Rs.',
        'low_stock_default' => '5',
        'expiry_alert_days' => '60',
        'default_delivery_fee' => '350',
        'receipt_footer' => 'Thank you for shopping with us!',
        'invoice_terms' => "Payment due within 30 days.
Goods once sold are not returnable unless damaged on arrival.",
        'logo' => '',
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('settings.all', fn () => static::pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }
}
