{{-- Phone / tablet navigation bar (hidden on desktop) --}}
@php($u = auth()->user())
<nav class="rt-bottom-nav" aria-label="Quick navigation">
    <a href="{{ route('root') }}" class="{{ request()->routeIs('root') ? 'active' : '' }}">
        <iconify-icon icon="solar:home-2-{{ request()->routeIs('root') ? 'bold' : 'outline' }}"></iconify-icon>Home
    </a>
    @if ($u->canAccess('orders'))
        <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <iconify-icon icon="solar:delivery-{{ request()->routeIs('admin.orders.*') ? 'bold' : 'outline' }}"></iconify-icon>Orders
        </a>
    @endif
    @if ($u->canAccess('pos'))
        <a href="{{ route('admin.pos.index') }}" class="rt-fab" aria-label="New sale (POS)">
            <iconify-icon icon="solar:cart-large-minimalistic-bold"></iconify-icon>
        </a>
    @endif
    @if ($u->canAccess('stock'))
        <a href="{{ route('admin.stock.index') }}" class="{{ request()->routeIs('admin.stock.*') ? 'active' : '' }}">
            <iconify-icon icon="solar:layers-minimalistic-{{ request()->routeIs('admin.stock.*') ? 'bold' : 'outline' }}"></iconify-icon>Stock
        </a>
    @elseif ($u->canAccess('products'))
        <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
            <iconify-icon icon="solar:box-outline"></iconify-icon>Products
        </a>
    @endif
    <button type="button" data-rt-menu>
        <iconify-icon icon="solar:widget-4-outline"></iconify-icon>Menu
    </button>
</nav>
