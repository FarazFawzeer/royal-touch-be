<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Low & out of stock', 'subtitle' => 'Items at or below their alert level. Time to re-order.',
        'actions' => auth()->user()->canAccess('purchases') ? '<a href="'.route('admin.purchases.create').'" class="btn btn-primary">New purchase</a>' : null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>SKU</th><th>Brand</th><th class="num">In stock</th><th class="num">Alert at</th><th class="num">Last cost</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('admin.products.show', $v->product_id)); ?>" class="fw-medium"><?php echo e($v->full_name); ?></a></td>
                            <td><?php echo e($v->sku); ?></td>
                            <td><?php echo e($v->product->brand?->name); ?></td>
                            <td class="num"><span class="badge fs-12 <?php echo e($v->stock_qty <= 0 ? 'bg-danger' : 'bg-warning'); ?>"><?php echo e($v->stock_qty <= 0 ? 'Out' : $v->stock_qty); ?></span></td>
                            <td class="num"><?php echo e($v->low_stock_threshold); ?></td>
                            <td class="num"><?php echo e(money($v->cost_price)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="text-center text-muted py-5">Everything is above its alert level. 🎉</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($variants->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Low stock'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/stock/low.blade.php ENDPATH**/ ?>