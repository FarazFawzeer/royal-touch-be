<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.explode(' ', $user->name)[0], 'subtitle' => now()->format('l, d F Y')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row g-3 mb-1">
        <?php if(isset($todaySales)): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-primary-subtle text-primary"><iconify-icon icon="solar:wallet-money-outline"></iconify-icon></span>
                    <div><p>Sales today</p><h4><?php echo e(money($todaySales)); ?></h4></div>
                </div></div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-success-subtle text-success"><iconify-icon icon="solar:graph-up-outline"></iconify-icon></span>
                    <div><p>Sales this month</p><h4><?php echo e(money($monthSales)); ?></h4>
                        <small class="text-muted">Gross profit <?php echo e(money($monthGross)); ?></small></div>
                </div></div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="<?php echo e(route('admin.invoices.index', ['status' => 'unpaid'])); ?>" class="card h-100 text-reset"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-warning-subtle text-warning"><iconify-icon icon="solar:bill-list-outline"></iconify-icon></span>
                    <div><p>Wholesale owed to us</p><h4><?php echo e(money($receivable)); ?></h4></div>
                </div></a>
            </div>
        <?php elseif(isset($posToday)): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-primary-subtle text-primary"><iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon></span>
                    <div><p>My shop sales today</p><h4><?php echo e(money($posToday->total)); ?></h4><small class="text-muted"><?php echo e($posToday->n); ?> receipts</small></div>
                </div></div>
            </div>
        <?php endif; ?>

        <?php if(isset($codPending)): ?>
            <div class="col-sm-6 col-xl-3">
                <a href="<?php echo e(route('admin.orders.index', ['cod' => 'pending'])); ?>" class="card h-100 text-reset"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-info-subtle text-info"><iconify-icon icon="solar:hand-money-outline"></iconify-icon></span>
                    <div><p>COD with couriers</p><h4><?php echo e(money($codPending)); ?></h4></div>
                </div></a>
            </div>
        <?php endif; ?>
    </div>

    <?php if(isset($orderCounts)): ?>
        <div class="row g-3 mb-1">
            <?php $__currentLoopData = ['pending' => ['New / pending', 'warning', 'solar:inbox-in-outline'], 'confirmed' => ['To pack', 'info', 'solar:box-outline'], 'packed' => ['Ready to send', 'primary', 'solar:box-minimalistic-outline'], 'dispatched' => ['With courier', 'secondary', 'solar:delivery-outline']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => [$label, $color, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-6 col-xl-3">
                    <a href="<?php echo e(route('admin.orders.index', ['status' => $status])); ?>" class="card h-100 text-reset"><div class="card-body rt-stat">
                        <span class="rt-stat-icon bg-<?php echo e($color); ?>-subtle text-<?php echo e($color); ?>"><iconify-icon icon="<?php echo e($icon); ?>"></iconify-icon></span>
                        <div><p><?php echo e($label); ?></p><h4><?php echo e($orderCounts[$status] ?? 0); ?></h4></div>
                    </div></a>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php if(isset($daily)): ?>
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Sales — last 30 days</h5>
                        <a href="<?php echo e(route('admin.reports.index')); ?>" class="btn btn-sm btn-light">Reports</a>
                    </div>
                    <div class="card-body"><div id="salesChart" style="min-height: 300px"></div></div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">This month by channel</h5></div>
                    <div class="card-body">
                        <?php $__currentLoopData = $monthChannels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <div><div class="fw-medium"><?php echo e($c['label']); ?></div><small class="text-muted"><?php echo e($c['count']); ?> sales</small></div>
                                <div class="text-end"><div><?php echo e(money($c['revenue'])); ?></div><small class="text-success">profit <?php echo e(money($c['revenue'] - $c['cost'])); ?></small></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($recentOrders)): ?>
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Latest orders</h5>
                        <a href="<?php echo e(route('admin.orders.index')); ?>" class="btn btn-sm btn-light">All orders</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr onclick="location='<?php echo e(route('admin.orders.show', $o)); ?>'" style="cursor:pointer">
                                        <td><div class="fw-medium"><?php echo e($o->order_no); ?></div><small class="text-muted"><?php echo e($o->created_at->diffForHumans()); ?></small></td>
                                        <td><?php echo e($o->customer_name); ?><br><small class="text-muted"><?php echo e($o->source_label); ?></small></td>
                                        <td class="num"><?php echo e(money($o->total)); ?></td>
                                        <td><span class="badge bg-<?php echo e($o->status_color); ?>-subtle text-<?php echo e($o->status_color); ?>"><?php echo e($o->status_label); ?></span></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr><td class="text-center text-muted py-4">No orders yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if(isset($lowStock)): ?>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Low stock <span class="badge bg-danger ms-1"><?php echo e($lowStockCount); ?></span></h5>
                        <a href="<?php echo e(route('admin.stock.low')); ?>" class="btn btn-sm btn-light">View</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php $__empty_1 = true; $__currentLoopData = $lowStock; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-truncate me-2"><?php echo e($v->full_name); ?></span>
                                <span class="badge <?php echo e($v->stock_qty <= 0 ? 'bg-danger' : 'bg-warning'); ?>"><?php echo e($v->stock_qty); ?></span>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <li class="list-group-item text-muted">Everything is well stocked.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Expiring ≤ <?php echo e($expiryDays); ?>d <span class="badge bg-info ms-1"><?php echo e($expiringCount); ?></span></h5>
                        <a href="<?php echo e(route('admin.stock.expiry')); ?>" class="btn btn-sm btn-light">View</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php $__empty_1 = true; $__currentLoopData = $expiring; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-truncate me-2"><?php echo e($b->variant?->full_name); ?> <small class="text-muted">×<?php echo e($b->qty_remaining); ?></small></span>
                                <small class="<?php echo e($b->expiry_date->isPast() ? 'text-danger fw-bold' : 'text-muted'); ?>"><?php echo e($b->expiry_date->format('d M y')); ?></small>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <li class="list-group-item text-muted">Nothing expiring soon.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if(! isset($daily) && ! isset($recentOrders) && ! isset($lowStock) && ! isset($posToday)): ?>
        <div class="card"><div class="card-body text-center py-5 text-muted">
            Your login does not have any areas yet. Ask the owner to give you access.
        </div></div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
    <?php if(isset($daily)): ?>
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
        <script>
            (function () {
                const daily = <?php echo json_encode($daily, 15, 512) ?>;
                const days = Object.keys(daily);
                const series = [
                    { name: 'Shop (POS)', data: days.map(d => daily[d].pos) },
                    { name: 'Online orders', data: days.map(d => daily[d].orders) },
                    { name: 'Wholesale', data: days.map(d => daily[d].wholesale) },
                ];
                new ApexCharts(document.querySelector('#salesChart'), {
                    chart: { type: 'bar', height: 300, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
                    series,
                    xaxis: { categories: days.map(d => new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })), labels: { rotate: -45, hideOverlappingLabels: true } },
                    yaxis: { labels: { formatter: v => v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v } },
                    dataLabels: { enabled: false },
                    plotOptions: { bar: { columnWidth: '60%', borderRadius: 2 } },
                    colors: ['#7e57c2', '#26a69a', '#ffa726'],
                    legend: { position: 'top' },
                    tooltip: { y: { formatter: v => RT.money(v) } },
                }).render();
            })();
        </script>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Dashboard'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/index.blade.php ENDPATH**/ ?>