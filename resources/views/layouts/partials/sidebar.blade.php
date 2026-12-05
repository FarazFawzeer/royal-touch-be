@php
    $u = auth()->user();
    $nav = function (string $label, string $icon, string $route, string $pattern) {
        $active = request()->routeIs($pattern) ? 'active' : '';
        return '<li class="nav-item"><a class="nav-link '.$active.'" href="'.route($route).'"><span class="nav-icon"><iconify-icon icon="'.$icon.'"></iconify-icon></span><span class="nav-text">'.$label.'</span></a></li>';
    };
    $group = function (string $id, string $label, string $icon, array $links) {
        $open = collect($links)->contains(fn ($l) => request()->routeIs($l[2]));
        $html = '<li class="nav-item"><a class="nav-link menu-arrow '.($open ? '' : 'collapsed').'" href="#'.$id.'" data-bs-toggle="collapse" role="button" aria-expanded="'.($open ? 'true' : 'false').'" aria-controls="'.$id.'">';
        $html .= '<span class="nav-icon"><iconify-icon icon="'.$icon.'"></iconify-icon></span><span class="nav-text">'.$label.'</span></a>';
        $html .= '<div class="collapse '.($open ? 'show' : '').'" id="'.$id.'"><ul class="nav sub-navbar-nav">';
        foreach ($links as [$text, $route, $pattern]) {
            $html .= '<li class="sub-nav-item"><a class="sub-nav-link '.(request()->routeIs($pattern) ? 'active' : '').'" href="'.route($route).'">'.$text.'</a></li>';
        }
        return $html.'</ul></div></li>';
    };
@endphp
<div class="app-sidebar">
    <div class="logo-box">
        <a href="{{ route('root') }}" class="logo-dark d-flex align-items-center h-100 px-1">
            <span class="logo-lg">@include('partials.brand-logo', ['size' => 17])</span>
            <span class="logo-sm">@include('partials.brand-logo', ['short' => true, 'size' => 18])</span>
        </a>
        <a href="{{ route('root') }}" class="logo-light d-flex align-items-center h-100 px-1">
            <span class="logo-lg">@include('partials.brand-logo', ['size' => 17])</span>
            <span class="logo-sm">@include('partials.brand-logo', ['short' => true, 'size' => 18])</span>
        </a>
    </div>

    <div class="scrollbar" data-simplebar>
        <ul class="navbar-nav" id="navbar-nav">
            <li class="menu-title">Overview</li>
            {!! $nav('Dashboard', 'solar:home-2-outline', 'root', 'root') !!}

            @if ($u->canAccess('pos'))
                {!! $group('navPos', 'Shop Billing (POS)', 'solar:cart-large-minimalistic-outline', [
                    ['New sale', 'admin.pos.index', 'admin.pos.index'],
                    ['Sales history', 'admin.pos.sales', 'admin.pos.sales'],
                ]) !!}
            @endif

            @if ($u->canAccess('orders'))
                {!! $group('navOrders', 'Online Orders', 'solar:delivery-outline', [
                    ['All orders', 'admin.orders.index', 'admin.orders.index'],
                    ['New order', 'admin.orders.create', 'admin.orders.create'],
                ]) !!}
            @endif

            @if ($u->canAccess('wholesale'))
                {!! $group('navWholesale', 'Wholesale', 'solar:buildings-2-outline', [
                    ['Invoices', 'admin.invoices.index', 'admin.invoices.index'],
                    ['New invoice', 'admin.invoices.create', 'admin.invoices.create'],
                    ['Customers', 'admin.customers.index', 'admin.customers.*'],
                    ['Payments received', 'admin.payments.index', 'admin.payments.*'],
                ]) !!}
            @endif

            @if ($u->canAccess('products') || $u->canAccess('stock') || $u->canAccess('purchases'))
                <li class="menu-title">Inventory</li>
            @endif

            @if ($u->canAccess('products'))
                {!! $group('navProducts', 'Products', 'solar:box-outline', [
                    ['All products', 'admin.products.index', 'admin.products.index'],
                    ['Add product', 'admin.products.create', 'admin.products.create'],
                    ['Brands', 'admin.brands.index', 'admin.brands.*'],
                    ['Categories', 'admin.categories.index', 'admin.categories.*'],
                ]) !!}
            @endif

            @if ($u->canAccess('purchases'))
                {!! $group('navPurchases', 'Buying', 'solar:bag-4-outline', [
                    ['Purchases', 'admin.purchases.index', 'admin.purchases.index'],
                    ['New purchase', 'admin.purchases.create', 'admin.purchases.create'],
                    ['Suppliers', 'admin.suppliers.index', 'admin.suppliers.*'],
                ]) !!}
            @endif

            @if ($u->canAccess('stock'))
                {!! $group('navStock', 'Stock', 'solar:layers-minimalistic-outline', [
                    ['Stock levels', 'admin.stock.index', 'admin.stock.index'],
                    ['Low stock', 'admin.stock.low', 'admin.stock.low'],
                    ['Expiring soon', 'admin.stock.expiry', 'admin.stock.expiry'],
                    ['Adjust stock', 'admin.stock.adjust', 'admin.stock.adjust'],
                    ['Stock history', 'admin.stock.movements', 'admin.stock.movements'],
                ]) !!}
            @endif

            @if ($u->canAccess('expenses') || $u->canAccess('reports'))
                <li class="menu-title">Money</li>
            @endif
            @if ($u->canAccess('expenses'))
                {!! $nav('Expenses', 'solar:wallet-money-outline', 'admin.expenses.index', 'admin.expenses.*') !!}
            @endif
            @if ($u->canAccess('reports'))
                {!! $nav('Reports', 'solar:chart-square-outline', 'admin.reports.index', 'admin.reports.*') !!}
            @endif

            @if ($u->canAccess('users') || $u->canAccess('settings'))
                <li class="menu-title">Admin</li>
            @endif
            @if ($u->canAccess('users'))
                {!! $nav('Staff logins', 'solar:users-group-rounded-outline', 'admin.users.index', 'admin.users.*') !!}
            @endif
            @if ($u->canAccess('settings'))
                {!! $nav('Settings', 'solar:settings-outline', 'admin.settings.edit', 'admin.settings.*') !!}
            @endif
            {!! $nav('My profile', 'solar:user-circle-outline', 'admin.profile.edit', 'admin.profile.*') !!}
        </ul>
    </div>
</div>
