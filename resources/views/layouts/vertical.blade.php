<!DOCTYPE html>
<html lang="en" @yield('html-attribute')>

<head>
    @include('layouts.partials/title-meta')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials/head-css')
</head>

<body>
    <div class="app-wrapper">
        @include('layouts.partials/sidebar')
        @include('layouts.partials/topbar')

        <div class="page-content">
            <div class="container-fluid">
                @include('partials.section-tabs')
                @include('partials.alerts')
                @yield('content')
            </div>
            @include('layouts.partials/footer')
        </div>
    </div>
    {{-- Label phone table cards before the first paint (the card layout itself is pure CSS) --}}
    <script>
        window.RTLabelTables = function (root) {
            (root || document).querySelectorAll('table.table-hover:not(.no-stack)').forEach(function (table) {
                var heads = [].map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
                if (!heads.length) return;
                table.classList.add('rt-stack');
                table.querySelectorAll('tbody tr').forEach(function (tr) {
                    var i = 0;
                    [].forEach.call(tr.children, function (td) {
                        if (!td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i] || '');
                        i += parseInt(td.getAttribute('colspan') || '1', 10);
                    });
                });
            });
        };
        RTLabelTables();
    </script>

    @include('layouts.partials/bottom-nav')

    <script>
        window.RT_CONFIG = {
            currency: @json(setting('currency_symbol', 'Rs.')),
            csrf: @json(csrf_token()),
            variantSearchUrl: @json(route('admin.variants.search')),
        };
    </script>
    <script src="{{ asset('js/admin.js') }}?v=9"></script>
    @include('layouts.partials/vendor-scripts')
</body>

</html>
