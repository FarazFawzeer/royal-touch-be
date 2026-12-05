<?php

use App\Models\Setting;

if (! function_exists('money')) {
    /** Format an amount in the business currency, e.g. Rs. 1,250.00 */
    function money($amount, bool $symbol = true): string
    {
        $formatted = number_format((float) $amount, 2);

        return $symbol ? Setting::get('currency_symbol', 'Rs.').' '.$formatted : $formatted;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}
