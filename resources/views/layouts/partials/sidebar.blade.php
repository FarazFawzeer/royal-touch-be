@php
    $u = auth()->user();
    // One link per area. Related pages (add, history, brands, suppliers...) are reached
    // from buttons and tabs on the area's own page, so the menu stays short.
    $menu = [
        'Overview' => [
            ['Dashboard', 'solar:home-2-outline', 'root', ['root'], true],
        ],
        'Sales' => [
            ['Shop billing (POS)', 'solar:cart-large-minimalistic-outline', 'admin.pos.index', ['admin.pos.*'], $u->canAccess('pos')],
            ['Online orders', 'solar:delivery-outline', 'admin.orders.index', ['admin.orders.*'], $u->canAccess('orders')],
            ['Wholesale', 'solar:buildings-2-outline', 'admin.invoices.index', ['admin.invoices.*', 'admin.customers.*', 'admin.payments.*'], $u->canAccess('wholesale')],
        ],
        'Inventory' => [
            ['Products', 'solar:box-outline', 'admin.products.index', ['admin.products.*', 'admin.brands.*', 'admin.categories.*'], $u->canAccess('products')],
            ['Purchases', 'solar:bag-4-outline', 'admin.purchases.index', ['admin.purchases.*', 'admin.suppliers.*'], $u->canAccess('purchases')],
            ['Stock', 'solar:layers-minimalistic-outline', 'admin.stock.index', ['admin.stock.*'], $u->canAccess('stock')],
        ],
        'Money' => [
            ['Expenses', 'solar:wallet-money-outline', 'admin.expenses.index', ['admin.expenses.*'], $u->canAccess('expenses')],
            ['Reports', 'solar:chart-square-outline', 'admin.reports.index', ['admin.reports.*'], $u->canAccess('reports')],
        ],
        'Admin' => [
            ['Staff logins', 'solar:users-group-rounded-outline', 'admin.users.index', ['admin.users.*'], $u->canAccess('users')],
            ['Settings', 'solar:settings-outline', 'admin.settings.edit', ['admin.settings.*'], $u->canAccess('settings')],
        ],
    ];
@endphp
<div class="app-sidebar">
    <div class="logo-box">
        <a href="{{ route('root') }}" class="d-block text-center w-100">
            @include('partials.brand-logo')
            @include('partials.brand-logo', ['mark' => true, 'tile' => 40, 'class' => 'rt-brand-mark-only mx-auto'])
        </a>
    </div>

    <div class="scrollbar">
        <ul class="navbar-nav" id="navbar-nav">
            @foreach ($menu as $section => $links)
                @php($links = array_filter($links, fn ($l) => $l[4]))
                @continue(empty($links))
                <li class="menu-title">{{ $section }}</li>
                @foreach ($links as [$label, $icon, $route, $patterns])
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs(...$patterns) ? 'active' : '' }}" href="{{ route($route) }}" title="{{ $label }}">
                            <span class="nav-icon"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
                            <span class="nav-text">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
</div>
