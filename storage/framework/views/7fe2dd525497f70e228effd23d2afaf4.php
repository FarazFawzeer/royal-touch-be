<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => 'Products',
        'subtitle' => $products->total().' products',
        'actions' => '<a href="'.route('admin.products.create').'" class="btn btn-primary"><iconify-icon icon="solar:add-circle-outline" class="align-middle"></iconify-icon> Add product</a>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Name, SKU or scan barcode" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-2">
                    <select name="brand" class="form-select"><option value="">All brands</option>
                        <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if(request('brand') == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="category" class="form-select"><option value="">All categories</option>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(request('category') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Any status</option>
                        <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
                        <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
                        <option value="hidden" <?php if(request('status') === 'hidden'): echo 'selected'; endif; ?>>Hidden from website</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill">Filter</button><a href="<?php echo e(route('admin.products.index')); ?>" class="btn btn-light">Reset</a></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light">
                    <tr><th>Product</th><th>Brand / Category</th><th>Sizes / shades</th><th class="num">Retail price</th><th class="num">Stock</th><th>Website</th><th></th></tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($stock = $p->variants->sum('stock_qty')); ?>
                        <?php ($prices = $p->variants->pluck('retail_price')); ?>
                        <tr>
                            <td>
                                <a href="<?php echo e(route('admin.products.show', $p)); ?>" class="d-flex align-items-center gap-2 text-reset">
                                    <img src="<?php echo e($p->image_url); ?>" class="thumb" alt="">
                                    <span><span class="fw-medium d-block"><?php echo e($p->name); ?></span>
                                        <?php if (! ($p->is_active)): ?><span class="badge bg-secondary">Inactive</span><?php endif; ?>
                                        <?php if($p->is_featured): ?><span class="badge bg-warning-subtle text-warning">Featured</span><?php endif; ?>
                                    </span>
                                </a>
                            </td>
                            <td><?php echo e($p->brand?->name ?? '—'); ?><br><small class="text-muted"><?php echo e($p->category?->name); ?></small></td>
                            <td><small><?php echo e($p->variants->pluck('name')->implode(', ')); ?></small></td>
                            <td class="num"><?php echo e($prices->min() == $prices->max() ? money($prices->min()) : money($prices->min()).' – '.number_format($prices->max(), 2)); ?></td>
                            <td class="num">
                                <span class="badge <?php echo e($stock <= 0 ? 'bg-danger' : ($p->variants->contains(fn ($v) => $v->is_low_stock) ? 'bg-warning' : 'bg-success')); ?>"><?php echo e($stock); ?></span>
                            </td>
                            <td><?php echo $p->show_on_website && $p->is_active ? '<span class="text-success">Shown</span>' : '<span class="text-muted">Hidden</span>'; ?></td>
                            <td class="text-end table-sm-actions">
                                <a href="<?php echo e(route('admin.products.edit', $p)); ?>" class="btn btn-sm btn-light">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No products found. <a href="<?php echo e(route('admin.products.create')); ?>">Add your first product</a>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($products->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Products'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/catalog/products/index.blade.php ENDPATH**/ ?>