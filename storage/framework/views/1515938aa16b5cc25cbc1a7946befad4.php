<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Stock levels', 'actions' => '<a href="'.route('admin.stock.adjust').'" class="btn btn-light">Adjust stock</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row g-3 mb-1">
        <?php $__currentLoopData = [
            ['Items in stock', number_format($summary['items']), 'primary', 'solar:box-outline'],
            ['Units', number_format($summary['units']), 'info', 'solar:layers-outline'],
            ['Value at cost', money($summary['cost_value']), 'success', 'solar:wallet-outline'],
            ['Value at retail', money($summary['retail_value']), 'warning', 'solar:tag-price-outline'],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $color, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body rt-stat">
                <span class="rt-stat-icon bg-<?php echo e($color); ?>-subtle text-<?php echo e($color); ?>"><iconify-icon icon="<?php echo e($icon); ?>"></iconify-icon></span>
                <div><p><?php echo e($label); ?></p><h4><?php echo e($value); ?></h4></div>
            </div></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="d-flex gap-2 mb-3">
        <a href="<?php echo e(route('admin.stock.low')); ?>" class="btn btn-sm btn-soft-danger"><?php echo e($summary['low']); ?> low / out of stock</a>
        <a href="<?php echo e(route('admin.stock.expiry')); ?>" class="btn btn-sm btn-soft-warning"><?php echo e($summary['expiring']); ?> batches expiring soon</a>
    </div>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Product, SKU or barcode" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-2"><select name="brand" class="form-select"><option value="">All brands</option><?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if(request('brand') == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-2"><select name="category" class="form-select"><option value="">All categories</option><?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(request('category') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-2"><select name="filter" class="form-select">
                    <option value="">All items</option>
                    <option value="in" <?php if(request('filter') === 'in'): echo 'selected'; endif; ?>>In stock</option>
                    <option value="low" <?php if(request('filter') === 'low'): echo 'selected'; endif; ?>>Low stock</option>
                    <option value="out" <?php if(request('filter') === 'out'): echo 'selected'; endif; ?>>Out of stock</option>
                </select></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>SKU / Barcode</th><th>Brand</th><th class="num">Retail</th><th class="num">Cost</th><th class="num">In stock</th><th class="num">Alert at</th><th></th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('admin.products.show', $v->product_id)); ?>" class="fw-medium"><?php echo e($v->full_name); ?></a></td>
                            <td><?php echo e($v->sku); ?><br><small class="text-muted"><?php echo e($v->barcode); ?></small></td>
                            <td><?php echo e($v->product->brand?->name); ?></td>
                            <td class="num"><?php echo e(money($v->retail_price)); ?></td>
                            <td class="num"><?php echo e(money($v->cost_price)); ?></td>
                            <td class="num"><span class="badge fs-12 <?php echo e($v->stock_qty <= 0 ? 'bg-danger' : ($v->is_low_stock ? 'bg-warning' : 'bg-success')); ?>"><?php echo e($v->stock_qty); ?></span></td>
                            <td class="num text-muted"><?php echo e($v->low_stock_threshold); ?></td>
                            <td class="text-end"><a href="<?php echo e(route('admin.stock.adjust', ['variant' => $v->id])); ?>" class="btn btn-sm btn-light">Adjust</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No items found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($variants->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Stock levels'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/stock/index.blade.php ENDPATH**/ ?>