@php
    $u = auth()->user();
    $alerts = [];
    if ($u->canAccess('orders')) {
        $pending = \App\Models\Order::where('status', 'pending')->count();
        if ($pending) $alerts[] = ['icon' => 'solar:delivery-outline', 'color' => 'warning', 'text' => "$pending new order(s) waiting to be confirmed", 'url' => route('admin.orders.index', ['status' => 'pending'])];
    }
    if ($u->canAccess('stock')) {
        $low = \App\Models\ProductVariant::where('is_active', true)->whereHas('product', fn ($q) => $q->where('is_active', true))->lowStock()->count();
        if ($low) $alerts[] = ['icon' => 'solar:box-minimalistic-outline', 'color' => 'danger', 'text' => "$low item(s) low or out of stock", 'url' => route('admin.stock.low')];
        $exp = \App\Models\StockBatch::expiringWithin((int) setting('expiry_alert_days', 60))->count();
        if ($exp) $alerts[] = ['icon' => 'solar:calendar-mark-outline', 'color' => 'info', 'text' => "$exp batch(es) expiring soon", 'url' => route('admin.stock.expiry')];
    }
    if ($u->canAccess('wholesale')) {
        $overdue = \App\Models\Invoice::whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', today())->count();
        if ($overdue) $alerts[] = ['icon' => 'solar:bill-cross-outline', 'color' => 'danger', 'text' => "$overdue wholesale invoice(s) overdue", 'url' => route('admin.invoices.index', ['status' => 'overdue'])];
    }
@endphp
<header class="app-topbar">
    <div class="container-fluid">
        <div class="navbar-header">
            <div class="d-flex align-items-center gap-2">
                <div class="topbar-item">
                    <button type="button" class="button-toggle-menu topbar-button">
                        <iconify-icon icon="solar:hamburger-menu-outline" class="fs-24 align-middle"></iconify-icon>
                    </button>
                </div>
                <a href="{{ route('root') }}" class="d-xl-none">@include('partials.brand-logo', ['mark' => true, 'tile' => 36])</a>
                <p class="rt-topbar-title d-none d-sm-block">{{ $subtitle ?? 'Dashboard' }}</p>
                @if ($u->canAccess('pos'))
                    <a href="{{ route('admin.pos.index') }}" class="btn btn-sm btn-primary d-none d-lg-inline-flex align-items-center gap-1 ms-2">
                        <iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon> POS
                    </a>
                @endif
                @if ($u->canAccess('orders'))
                    <a href="{{ route('admin.orders.create') }}" class="btn btn-sm btn-light d-none d-lg-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:add-circle-outline"></iconify-icon> New order
                    </a>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2">
                <div class="topbar-item">
                    <button type="button" class="topbar-button" id="light-dark-mode">
                        <iconify-icon icon="solar:moon-outline" class="fs-22 align-middle light-mode"></iconify-icon>
                        <iconify-icon icon="solar:sun-2-outline" class="fs-22 align-middle dark-mode"></iconify-icon>
                    </button>
                </div>

                <div class="dropdown topbar-item">
                    <button type="button" class="topbar-button position-relative" id="alerts-dropdown"
                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Alerts">
                        <iconify-icon icon="solar:bell-bing-outline" class="fs-22 align-middle"></iconify-icon>
                        @if (count($alerts))
                            <span class="position-absolute topbar-badge fs-10 translate-middle badge bg-danger rounded-pill">{{ count($alerts) }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu py-0 dropdown-lg dropdown-menu-end" aria-labelledby="alerts-dropdown">
                        <div class="px-3 py-2 border-bottom">
                            <h6 class="m-0 fs-16 fw-semibold">Alerts</h6>
                        </div>
                        @forelse ($alerts as $a)
                            <a href="{{ $a['url'] }}" class="dropdown-item p-2 text-wrap d-flex align-items-center gap-2">
                                <span class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-{{ $a['color'] }}-subtle text-{{ $a['color'] }} rounded-circle fs-20">
                                        <iconify-icon icon="{{ $a['icon'] }}"></iconify-icon>
                                    </span>
                                </span>
                                <span>{{ $a['text'] }}</span>
                            </a>
                        @empty
                            <p class="p-3 mb-0 text-muted text-center">All clear. Nothing needs attention.</p>
                        @endforelse
                    </div>
                </div>

                <div class="dropdown topbar-item">
                    <a type="button" class="rt-user-chip" id="page-header-user-dropdown"
                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <img
                            src="{{ image_url($u->image_path, 'images/users/avatar-6.jpg') }}" alt="">
                        <span class="d-none d-lg-inline text-start lh-sm">
                            <span class="d-block fw-medium">{{ $u->name }}</span>
                            <small class="text-muted text-capitalize">{{ $u->type }}</small>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header">{{ $u->name }}</h6>
                        <a class="dropdown-item" href="{{ route('admin.profile.edit') }}">
                            <iconify-icon icon="solar:user-outline" class="align-middle me-2 fs-18"></iconify-icon>My profile
                        </a>
                        <button type="button" class="dropdown-item d-none" data-rt-install>
                            <iconify-icon icon="solar:smartphone-2-outline" class="align-middle me-2 fs-18"></iconify-icon>Install app
                        </button>
                        <div class="dropdown-divider my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <iconify-icon icon="solar:logout-3-outline" class="align-middle me-2 fs-18"></iconify-icon>Log out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
