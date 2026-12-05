<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Customers', 'subtitle' => 'Wholesale customers with credit accounts, and retail customers from orders',
        'actions' => '<a href="'.route('admin.customers.create', ['type' => $type === 'retail' ? 'retail' : 'wholesale']).'" class="btn btn-primary">Add customer</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <ul class="nav nav-pills mb-3">
        <?php $__currentLoopData = ['wholesale' => 'Wholesale', 'retail' => 'Retail', 'all' => 'All']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="nav-item"><a class="nav-link <?php echo e($type === $k ? 'active' : ''); ?>" href="<?php echo e(route('admin.customers.index', ['type' => $k])); ?>"><?php echo e($l); ?></a></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="d-flex gap-2" style="max-width:460px">
                <input type="hidden" name="type" value="<?php echo e($type); ?>">
                <input name="q" class="form-control" placeholder="Name, business or phone" value="<?php echo e(request('q')); ?>"><button class="btn btn-light">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Customer</th><th>Phone</th><th>City</th><th>Type</th><th class="num">Orders</th><th class="num">Invoiced</th><th class="num">Balance owed</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($bal = (float) $c->opening_balance + (float) $c->invoiced - (float) $c->paid); ?>
                        <tr onclick="location='<?php echo e(route('admin.customers.show', $c)); ?>'" style="cursor:pointer">
                            <td><span class="fw-medium"><?php echo e($c->business_name ?: $c->name); ?></span><?php if($c->business_name): ?><br><small class="text-muted"><?php echo e($c->name); ?></small><?php endif; ?>
                                <?php if (! ($c->is_active)): ?><span class="badge bg-secondary">Inactive</span><?php endif; ?></td>
                            <td><?php echo e($c->phone); ?></td>
                            <td><?php echo e($c->city); ?></td>
                            <td><span class="badge <?php echo e($c->type === 'wholesale' ? 'bg-primary-subtle text-primary' : 'bg-light text-dark'); ?>"><?php echo e(ucfirst($c->type)); ?></span></td>
                            <td class="num"><?php echo e($c->orders_count); ?></td>
                            <td class="num"><?php echo e(money($c->invoiced)); ?></td>
                            <td class="num <?php echo e($bal > 0 ? 'text-danger fw-medium' : ''); ?>"><?php echo e(money($bal)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($customers->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Customers'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/customers/index.blade.php ENDPATH**/ ?>