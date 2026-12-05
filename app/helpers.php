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

if (! function_exists('image_url')) {
    /**
     * Public URL for an uploaded picture, preferring its fast WebP copy (same name, .webp).
     * Falls back to the original file, then to $default (a path under public/), then null.
     */
    function image_url(?string $path, ?string $default = null): ?string
    {
        if (! $path) {
            return $default ? asset($default) : null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        static $seen = [];
        if (! array_key_exists($path, $seen)) {
            $webp = \App\Services\ImageOptimizer::webpPath($path);
            $seen[$path] = (str_starts_with($path, 'uploads/') && $webp !== $path && is_file(public_path($webp))) ? $webp : $path;
        }

        return asset($seen[$path]);
    }
}

if (! function_exists('original_image_url')) {
    /** URL of the original upload (for print, PDFs and older browsers). */
    function original_image_url(?string $path): ?string
    {
        return $path ? asset($path) : null;
    }
}

if (! function_exists('webp_url')) {
    /** URL of the WebP copy of an upload, or null if there is none (API: lets the website use <picture>). */
    function webp_url(?string $path): ?string
    {
        if (! $path || ! str_starts_with($path, 'uploads/')) {
            return null;
        }
        $webp = \App\Services\ImageOptimizer::webpPath($path);

        return $webp !== $path && is_file(public_path($webp)) ? asset($webp) : null;
    }
}
