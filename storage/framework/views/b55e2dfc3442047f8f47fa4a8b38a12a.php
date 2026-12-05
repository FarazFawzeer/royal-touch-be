<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Suppliers', 'actions' => '<a href="'.route('admin.suppliers.create').'" class="btn btn-primary">Add supplier</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="d-flex gap-2" style="max-width:420px"><input name="q" class="form-control" placeholder="Search name or phone" value="<?php echo e(request('q')); ?>"><button class="btn btn-light">Search</button></form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Supplier</th><th>Contact</th><th class="num">Purchases</th><th class="num">Total bought</th><th class="num">We owe</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($due = (float) $s->total_purchased - (float) $s->total_paid); ?>
                        <tr onclick="location='<?php echo e(route('admin.suppliers.show', $s)); ?>'" style="cursor:pointer">
                            <td class="fw-medium"><?php echo e($s->name); ?> <?php if (! ($s->is_active)): ?><span class="badge bg-secondary">Inactive</span><?php endif; ?></td>
                            <td><?php echo e($s->contact_person); ?><br><small class="text-muted"><?php echo e($s->phone); ?></small></td>
                            <td class="num"><?php echo e($s->purchases_count); ?></td>
                            <td class="num"><?php echo e(money($s->total_purchased)); ?></td>
                            <td class="num <?php echo e($due > 0 ? 'text-danger fw-medium' : ''); ?>"><?php echo e(money($due)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No suppliers yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($suppliers->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Suppliers'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/purchases/suppliers/index.blade.php ENDPATH**/ ?>