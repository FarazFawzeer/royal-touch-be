<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Web app manifest: lets staff "Add to Home screen" / "Install app" so the admin panel opens
 * full-screen like a normal app, with the Royal Touch icon. Name follows Settings > Business name.
 */
class AppManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $name = setting('business_name', config('app.name'));
        $icon = fn (string $file, string $size, string $purpose = 'any') => [
            'src' => asset('images/app/'.$file), 'sizes' => $size, 'type' => 'image/png', 'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/',
            'name' => $name,
            'short_name' => mb_strimwidth(trim(str_ireplace('Cosmetics', '', $name)) ?: $name, 0, 14, ''),
            'description' => $name.' — sales, orders, stock and reports',
            'start_url' => rtrim(url('/'), '/').'/?source=app',
            'scope' => url('/').'/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'any',
            'background_color' => '#0e332e',
            'theme_color' => '#0e332e',
            'lang' => 'en',
            'dir' => 'ltr',
            'categories' => ['business', 'productivity', 'shopping'],
            'prefer_related_applications' => false,
            'icons' => [
                $icon('icon-192.png', '192x192'),
                $icon('icon-512.png', '512x512'),
                $icon('icon-maskable-192.png', '192x192', 'maskable'),
                $icon('icon-maskable-512.png', '512x512', 'maskable'),
            ],
            // Long-press the home-screen icon to jump straight to these.
            'shortcuts' => [
                ['name' => 'New sale (POS)', 'short_name' => 'POS', 'url' => route('admin.pos.index'), 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'New order', 'short_name' => 'New order', 'url' => route('admin.orders.create'), 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'Online orders', 'short_name' => 'Orders', 'url' => route('admin.orders.index'), 'icons' => [$icon('shortcut-96.png', '96x96')]],
                ['name' => 'Stock', 'short_name' => 'Stock', 'url' => route('admin.stock.index'), 'icons' => [$icon('shortcut-96.png', '96x96')]],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
