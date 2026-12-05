<?php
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
?>
<div class="app-sidebar">
    <div class="logo-box">
        <a href="<?php echo e(route('root')); ?>" class="logo-dark d-flex align-items-center h-100 px-1">
            <span class="logo-lg"><?php echo $__env->make('partials.brand-logo', ['size' => 17], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
            <span class="logo-sm"><?php echo $__env->make('partials.brand-logo', ['short' => true, 'size' => 18], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
        </a>
        <a href="<?php echo e(route('root')); ?>" class="logo-light d-flex align-items-center h-100 px-1">
            <span class="logo-lg"><?php echo $__env->make('partials.brand-logo', ['size' => 17], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
            <span class="logo-sm"><?php echo $__env->make('partials.brand-logo', ['short' => true, 'size' => 18], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></span>
        </a>
    </div>

    <div class="scrollbar" data-simplebar>
        <ul class="navbar-nav" id="navbar-nav">
            <li class="menu-title">Overview</li>
            <?php echo $nav('Dashboard', 'solar:home-2-outline', 'root', 'root'); ?>


            <?php if($u->canAccess('pos')): ?>
                <?php echo $group('navPos', 'Shop Billing (POS)', 'solar:cart-large-minimalistic-outline', [
                    ['New sale', 'admin.pos.index', 'admin.pos.index'],
                    ['Sales history', 'admin.pos.sales', 'admin.pos.sales'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('orders')): ?>
                <?php echo $group('navOrders', 'Online Orders', 'solar:delivery-outline', [
                    ['All orders', 'admin.orders.index', 'admin.orders.index'],
                    ['New order', 'admin.orders.create', 'admin.orders.create'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('wholesale')): ?>
                <?php echo $group('navWholesale', 'Wholesale', 'solar:buildings-2-outline', [
                    ['Invoices', 'admin.invoices.index', 'admin.invoices.index'],
                    ['New invoice', 'admin.invoices.create', 'admin.invoices.create'],
                    ['Customers', 'admin.customers.index', 'admin.customers.*'],
                    ['Payments received', 'admin.payments.index', 'admin.payments.*'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('products') || $u->canAccess('stock') || $u->canAccess('purchases')): ?>
                <li class="menu-title">Inventory</li>
            <?php endif; ?>

            <?php if($u->canAccess('products')): ?>
                <?php echo $group('navProducts', 'Products', 'solar:box-outline', [
                    ['All products', 'admin.products.index', 'admin.products.index'],
                    ['Add product', 'admin.products.create', 'admin.products.create'],
                    ['Brands', 'admin.brands.index', 'admin.brands.*'],
                    ['Categories', 'admin.categories.index', 'admin.categories.*'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('purchases')): ?>
                <?php echo $group('navPurchases', 'Buying', 'solar:bag-4-outline', [
                    ['Purchases', 'admin.purchases.index', 'admin.purchases.index'],
                    ['New purchase', 'admin.purchases.create', 'admin.purchases.create'],
                    ['Suppliers', 'admin.suppliers.index', 'admin.suppliers.*'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('stock')): ?>
                <?php echo $group('navStock', 'Stock', 'solar:layers-minimalistic-outline', [
                    ['Stock levels', 'admin.stock.index', 'admin.stock.index'],
                    ['Low stock', 'admin.stock.low', 'admin.stock.low'],
                    ['Expiring soon', 'admin.stock.expiry', 'admin.stock.expiry'],
                    ['Adjust stock', 'admin.stock.adjust', 'admin.stock.adjust'],
                    ['Stock history', 'admin.stock.movements', 'admin.stock.movements'],
                ]); ?>

            <?php endif; ?>

            <?php if($u->canAccess('expenses') || $u->canAccess('reports')): ?>
                <li class="menu-title">Money</li>
            <?php endif; ?>
            <?php if($u->canAccess('expenses')): ?>
                <?php echo $nav('Expenses', 'solar:wallet-money-outline', 'admin.expenses.index', 'admin.expenses.*'); ?>

            <?php endif; ?>
            <?php if($u->canAccess('reports')): ?>
                <?php echo $nav('Reports', 'solar:chart-square-outline', 'admin.reports.index', 'admin.reports.*'); ?>

            <?php endif; ?>

            <?php if($u->canAccess('users') || $u->canAccess('settings')): ?>
                <li class="menu-title">Admin</li>
            <?php endif; ?>
            <?php if($u->canAccess('users')): ?>
                <?php echo $nav('Staff logins', 'solar:users-group-rounded-outline', 'admin.users.index', 'admin.users.*'); ?>

            <?php endif; ?>
            <?php if($u->canAccess('settings')): ?>
                <?php echo $nav('Settings', 'solar:settings-outline', 'admin.settings.edit', 'admin.settings.*'); ?>

            <?php endif; ?>
            <?php echo $nav('My profile', 'solar:user-circle-outline', 'admin.profile.edit', 'admin.profile.*'); ?>

        </ul>
    </div>
</div>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/layouts/partials/sidebar.blade.php ENDPATH**/ ?>