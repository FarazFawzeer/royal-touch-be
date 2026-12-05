<!DOCTYPE html>
<html lang="en" @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials/head-css')
    <link rel="stylesheet" href="{{ asset('css/royal-touch.css') }}?v=2">
</head>

<body>
    <div class="app-wrapper">
        @include('layouts.partials/sidebar')
        @include('layouts.partials/topbar')

        <div class="page-content">
            <div class="container-fluid">
                @include('partials.alerts')
                @yield('content')
            </div>
            @include('layouts.partials/footer')
        </div>
    </div>

    <script>
        window.RT_CONFIG = {
            currency: @json(setting('currency_symbol', 'Rs.')),
            csrf: @json(csrf_token()),
            variantSearchUrl: @json(route('admin.variants.search')),
        };
    </script>
    <script src="{{ asset('js/admin.js') }}?v=2"></script>
    @include('layouts.partials/vendor-scripts')
</body>

</html>
