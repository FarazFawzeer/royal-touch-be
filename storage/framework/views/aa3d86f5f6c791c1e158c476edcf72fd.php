<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Online orders', 'subtitle' => 'Website, WhatsApp, social media and phone orders',
        'actions' => '<a href="'.route('admin.orders.create').'" class="btn btn-primary">New order</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
        <li class="nav-item"><a class="nav-link <?php echo e(! request('status') && ! request('cod') ? 'active' : ''); ?>" href="<?php echo e(route('admin.orders.index')); ?>">All</a></li>
        <?php $__currentLoopData = \App\Models\Order::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="nav-item"><a class="nav-link <?php echo e(request('status') === $k ? 'active' : ''); ?>" href="<?php echo e(route('admin.orders.index', ['status' => $k])); ?>"><?php echo e($label); ?> <span class="badge bg-light text-dark ms-1"><?php echo e($counts[$k] ?? 0); ?></span></a></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <li class="nav-item ms-md-auto"><a class="nav-link <?php echo e(request('cod') ? 'active' : 'text-info'); ?>" href="<?php echo e(route('admin.orders.index', ['cod' => 'pending'])); ?>">COD to collect: <?php echo e(money($codPending)); ?></a></li>
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <input type="hidden" name="status" value="<?php echo e(request('status')); ?>">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Order no, name, phone or tracking no" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-2"><select name="source" class="form-select"><option value="">All sources</option><?php $__currentLoopData = \App\Models\Order::SOURCES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(request('source') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Source</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr onclick="location='<?php echo e(route('admin.orders.show', $o)); ?>'" style="cursor:pointer">
                            <td><span class="fw-medium"><?php echo e($o->order_no); ?></span><br><small class="text-muted"><?php echo e($o->created_at->format('d M, h:i A')); ?></small></td>
                            <td><?php echo e($o->customer_name); ?><br><small class="text-muted"><?php echo e($o->customer_phone); ?><?php echo e($o->city ? ' · '.$o->city : ''); ?></small></td>
                            <td><?php echo e($o->source_label); ?></td>
                            <td class="num"><?php echo e($o->items_count); ?></td>
                            <td class="num"><?php echo e(money($o->total)); ?></td>
                            <td><small><?php echo e($o->payment_method === 'cod' ? 'COD' : \App\Models\Order::PAYMENT_METHODS[$o->payment_method]); ?></small><br><?php echo $__env->make('partials.pay-badge', ['status' => $o->payment_status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                            <td><span class="badge bg-<?php echo e($o->status_color); ?>-subtle text-<?php echo e($o->status_color); ?> fs-12"><?php echo e($o->status_label); ?></span>
                                <?php if($o->tracking_no): ?><br><small class="text-muted"><?php echo e($o->courier); ?> <?php echo e($o->tracking_no); ?></small><?php endif; ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No orders found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($orders->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Online orders'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/orders/index.blade.php ENDPATH**/ ?>