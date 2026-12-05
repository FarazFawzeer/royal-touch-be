@php
    $rtName = setting('business_name', config('app.name'));
    $rtShort = \Illuminate\Support\Str::limit(trim(str_ireplace('Cosmetics', '', $rtName)) ?: $rtName, 14, '');
    $rtTitle = ($subtitle ?? 'Dashboard').' | '.$rtName;
    $rtDesc = $rtName.' business portal — shop billing, online orders, wholesale, stock and reports.';
@endphp
{{-- Basics --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $rtTitle }}</title>
<meta name="description" content="{{ $rtDesc }}">
<meta name="author" content="{{ $rtName }}">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#0e332e">
<meta name="format-detection" content="telephone=no">

{{-- Private staff portal: keep it out of Google and other search engines --}}
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<meta name="referrer" content="strict-origin-when-cross-origin">

{{-- Favicons (browser tab, bookmarks, Windows) --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/app/favicon-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/app/favicon-16.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/app/icon-192.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}">
<meta name="msapplication-TileColor" content="#0e332e">
<meta name="msapplication-TileImage" content="{{ asset('images/app/mstile-150.png') }}">

{{-- Installable app (Add to Home screen) --}}
<link rel="manifest" href="{{ route('manifest') }}">
<meta name="application-name" content="{{ $rtName }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $rtShort }}">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

{{-- Link preview when the portal address is shared (WhatsApp, Telegram, Messenger) --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $rtName }}">
<meta property="og:title" content="{{ $rtName }}">
<meta property="og:description" content="{{ $rtDesc }}">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:image" content="{{ asset('images/app/og-image.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $rtName }} logo">
<meta property="og:locale" content="en_LK">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $rtName }}">
<meta name="twitter:description" content="{{ $rtDesc }}">
<meta name="twitter:image" content="{{ asset('images/app/og-image.jpg') }}">

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(@json(asset('sw.js')), { scope: @json(url('/').'/') }).catch(function () {});
        });
    }
</script>
