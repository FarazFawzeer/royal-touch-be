<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Expiring stock', 'subtitle' => "Batches in stock that expire within {$days} days (or have already expired)"], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="d-flex gap-2 align-items-center" style="max-width:380px">
                <label class="text-nowrap">Within</label>
                <select name="days" class="form-select" onchange="this.form.submit()">
                    <?php $__currentLoopData = [30, 60, 90, 180, 365]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($d); ?>" <?php if($days == $d): echo 'selected'; endif; ?>><?php echo e($d); ?> days</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th>Time left</th><th class="num">Qty</th><th class="num">Value at cost</th><th></th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($left = (int) today()->diffInDays($b->expiry_date, false)); ?>
                        <tr class="<?php echo e($left < 0 ? 'table-danger' : ''); ?>">
                            <td><a href="<?php echo e(route('admin.products.show', $b->variant->product_id)); ?>" class="fw-medium"><?php echo e($b->variant->full_name); ?></a></td>
                            <td><?php echo e($b->batch_no ?: '—'); ?></td>
                            <td><?php echo e($b->expiry_date->format('d M Y')); ?></td>
                            <td><?php echo $left < 0 ? '<span class="badge bg-danger">Expired</span>' : '<span class="badge '.($left <= 30 ? 'bg-warning' : 'bg-info').'">'.$left.' days</span>'; ?></td>
                            <td class="num"><?php echo e($b->qty_remaining); ?></td>
                            <td class="num"><?php echo e(money($b->qty_remaining * $b->unit_cost)); ?></td>
                            <td class="text-end"><a href="<?php echo e(route('admin.stock.adjust', ['variant' => $b->product_variant_id])); ?>" class="btn btn-sm btn-light">Write off</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">Nothing expiring in this period.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($batches->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Expiring stock'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/stock/expiry.blade.php ENDPATH**/ ?>