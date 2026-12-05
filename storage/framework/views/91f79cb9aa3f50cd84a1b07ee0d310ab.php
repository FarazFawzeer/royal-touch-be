<?php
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
?>
<header class="app-topbar">
    <div class="container-fluid">
        <div class="navbar-header">
            <div class="d-flex align-items-center gap-2">
                <div class="topbar-item">
                    <button type="button" class="button-toggle-menu topbar-button">
                        <iconify-icon icon="solar:hamburger-menu-outline" class="fs-24 align-middle"></iconify-icon>
                    </button>
                </div>
                <?php if($u->canAccess('pos')): ?>
                    <a href="<?php echo e(route('admin.pos.index')); ?>" class="btn btn-sm btn-primary d-none d-md-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon> POS
                    </a>
                <?php endif; ?>
                <?php if($u->canAccess('orders')): ?>
                    <a href="<?php echo e(route('admin.orders.create')); ?>" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:add-circle-outline"></iconify-icon> New order
                    </a>
                <?php endif; ?>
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
                        <?php if(count($alerts)): ?>
                            <span class="position-absolute topbar-badge fs-10 translate-middle badge bg-danger rounded-pill"><?php echo e(count($alerts)); ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu py-0 dropdown-lg dropdown-menu-end" aria-labelledby="alerts-dropdown">
                        <div class="p-2 border-bottom bg-light bg-opacity-50">
                            <h6 class="m-0 fs-16 fw-semibold">Alerts</h6>
                        </div>
                        <?php $__empty_1 = true; $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <a href="<?php echo e($a['url']); ?>" class="dropdown-item p-2 border-bottom text-wrap d-flex align-items-center gap-2">
                                <span class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-<?php echo e($a['color']); ?>-subtle text-<?php echo e($a['color']); ?> rounded-circle fs-20">
                                        <iconify-icon icon="<?php echo e($a['icon']); ?>"></iconify-icon>
                                    </span>
                                </span>
                                <span><?php echo e($a['text']); ?></span>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <p class="p-3 mb-0 text-muted text-center">All clear. Nothing needs attention.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="dropdown topbar-item">
                    <a type="button" class="topbar-button d-flex align-items-center gap-2" id="page-header-user-dropdown"
                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <img class="rounded-circle" width="32" height="32" style="object-fit:cover"
                            src="<?php echo e($u->image_path ? asset($u->image_path) : asset('images/users/avatar-6.jpg')); ?>" alt="">
                        <span class="d-none d-lg-inline text-start lh-sm">
                            <span class="d-block fw-medium"><?php echo e($u->name); ?></span>
                            <small class="text-muted"><?php echo e($u->type); ?></small>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header"><?php echo e($u->name); ?></h6>
                        <a class="dropdown-item" href="<?php echo e(route('admin.profile.edit')); ?>">
                            <iconify-icon icon="solar:user-outline" class="align-middle me-2 fs-18"></iconify-icon>My profile
                        </a>
                        <div class="dropdown-divider my-1"></div>
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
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
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/layouts/partials/topbar.blade.php ENDPATH**/ ?>