<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Stock history', 'subtitle' => 'Every change to stock, newest first'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-3"><select name="type" class="form-select"><option value="">All types</option><?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(request('type') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-3"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>"></div>
                <div class="col-md-3"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>"></div>
                <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>When</th><th>Product</th><th>Type</th><th class="num">Qty</th><th class="num">Cost each</th><th>Batch expiry</th><th>Note</th><th>By</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td class="text-nowrap"><small><?php echo e($m->created_at->format('d M Y H:i')); ?></small></td>
                            <td><?php echo e($m->variant?->full_name); ?></td>
                            <td><small><?php echo e($m->type_label); ?></small></td>
                            <td class="num fw-medium <?php echo e($m->quantity > 0 ? 'text-success' : 'text-danger'); ?>"><?php echo e($m->quantity > 0 ? '+' : ''); ?><?php echo e($m->quantity); ?></td>
                            <td class="num"><small><?php echo e(money($m->unit_cost)); ?></small></td>
                            <td><small><?php echo e($m->batch?->expiry_date?->format('d M Y')); ?></small></td>
                            <td><small><?php echo e($m->note); ?></small></td>
                            <td><small><?php echo e($m->user?->name ?? 'Website'); ?></small></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No stock changes found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($movements->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Stock history'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/stock/movements.blade.php ENDPATH**/ ?>