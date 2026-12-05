{{-- Tabs that link the pages of one area (shown on the area's list pages, replaces sidebar sub-menus) --}}
@php
    $u = auth()->user();
    $sections = [
        [['New sale', 'admin.pos.index', 'pos'], ['Sales history', 'admin.pos.sales', 'pos']],
        [['Invoices', 'admin.invoices.index', 'wholesale'], ['Customers', 'admin.customers.index', 'wholesale'], ['Payments received', 'admin.payments.index', 'wholesale']],
        [['Products', 'admin.products.index', 'products'], ['Brands', 'admin.brands.index', 'products'], ['Categories', 'admin.categories.index', 'products']],
        [['Purchases', 'admin.purchases.index', 'purchases'], ['Suppliers', 'admin.suppliers.index', 'purchases']],
        [['Stock levels', 'admin.stock.index', 'stock'], ['Low stock', 'admin.stock.low', 'stock'], ['Expiring', 'admin.stock.expiry', 'stock'], ['History', 'admin.stock.movements', 'stock'], ['Adjust', 'admin.stock.adjust', 'stock']],
        [['Staff logins', 'admin.users.index', 'users'], ['Settings', 'admin.settings.edit', 'settings']],
    ];
    $current = request()->route()?->getName();
    $tabs = collect($sections)->first(fn ($s) => collect($s)->pluck(1)->contains($current));
    $tabs = $tabs ? array_values(array_filter($tabs, fn ($t) => $u->canAccess($t[2]))) : [];
@endphp
@if (count($tabs) > 1)
    <nav class="rt-tabs" aria-label="Section">
        @foreach ($tabs as [$label, $route])
            <a href="{{ route($route) }}" class="{{ $current === $route ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>
@endif
