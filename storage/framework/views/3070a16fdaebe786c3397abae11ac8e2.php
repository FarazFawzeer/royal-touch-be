<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => $product->name,
        'subtitle' => collect([$product->brand?->name, $product->category?->full_name])->filter()->implode(' · '),
        'actions' => '<a href="'.route('admin.products.edit', $product).'" class="btn btn-primary">Edit</a>'
            .(auth()->user()->canAccess('purchases') ? '<a href="'.route('admin.purchases.create').'" class="btn btn-light">Buy stock</a>' : '')
            .(auth()->user()->canAccess('stock') ? '<a href="'.route('admin.stock.adjust', ['variant' => $product->variants->first()?->id]).'" class="btn btn-light">Adjust stock</a>' : ''),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?php echo e($product->image_url); ?>" class="img-fluid rounded mb-3" style="max-height:260px" alt="">
                    <?php if($product->images->count()): ?>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><img src="<?php echo e($img->url); ?>" class="thumb" alt=""><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span>Status</span><?php echo $product->is_active ? '<span class="text-success">Active</span>' : '<span class="text-muted">Inactive</span>'; ?></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Website</span><?php echo $product->show_on_website ? '<span class="text-success">Shown when in stock</span>' : '<span class="text-muted">Hidden</span>'; ?></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Total in stock</span><b><?php echo e($product->total_stock); ?></b></li>
                </ul>
                <?php if($product->short_description || $product->description): ?>
                    <div class="card-body border-top">
                        <p class="fw-medium"><?php echo e($product->short_description); ?></p>
                        <div class="text-muted small" style="white-space: pre-line"><?php echo e($product->description); ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><?php echo e($product->variant_label); ?>s</h5></div>
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th><?php echo e($product->variant_label); ?></th><th>SKU / Barcode</th><th class="num">Retail</th><th class="num">Wholesale</th><th class="num">Last cost</th><th class="num">Stock</th></tr></thead>
                        <tbody>
                            <?php $__currentLoopData = $product->variants; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="fw-medium"><?php echo e($v->name); ?> <?php if (! ($v->is_active)): ?><span class="badge bg-secondary">Inactive</span><?php endif; ?></td>
                                    <td><?php echo e($v->sku); ?><br><small class="text-muted"><?php echo e($v->barcode); ?></small></td>
                                    <td class="num"><?php echo e(money($v->retail_price)); ?></td>
                                    <td class="num"><?php echo e(money($v->wholesale_price)); ?></td>
                                    <td class="num"><?php echo e(money($v->cost_price)); ?></td>
                                    <td class="num"><span class="badge <?php echo e($v->stock_qty <= 0 ? 'bg-danger' : ($v->is_low_stock ? 'bg-warning' : 'bg-success')); ?> fs-12"><?php echo e($v->stock_qty); ?></span></td>
                                </tr>
                                <?php if($v->batches->count()): ?>
                                    <tr class="bg-light bg-opacity-50"><td colspan="6" class="small py-1">
                                        <span class="text-muted">Batches:</span>
                                        <?php $__currentLoopData = $v->batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <span class="me-3"><?php echo e($b->qty_remaining); ?> pcs
                                                <?php if($b->expiry_date): ?>
                                                    · exp <span class="<?php echo e($b->expiry_date->isPast() ? 'text-danger fw-bold' : ($b->expiry_date->lte(now()->addDays((int) setting('expiry_alert_days', 60))) ? 'text-warning fw-bold' : '')); ?>"><?php echo e($b->expiry_date->format('d M Y')); ?></span>
                                                <?php endif; ?>
                                                <?php if($b->batch_no): ?>· #<?php echo e($b->batch_no); ?><?php endif; ?>
                                            </span>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </td></tr>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Recent stock changes</h5></div>
                <div class="table-responsive">
                    <table class="table table-sm table-centered mb-0">
                        <thead class="table-light"><tr><th>When</th><th>Item</th><th>Type</th><th class="num">Qty</th><th>Note</th><th>By</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><small><?php echo e($m->created_at->format('d M Y H:i')); ?></small></td>
                                    <td><small><?php echo e($m->variant?->name); ?></small></td>
                                    <td><small><?php echo e($m->type_label); ?></small></td>
                                    <td class="num <?php echo e($m->quantity > 0 ? 'text-success' : 'text-danger'); ?>"><?php echo e($m->quantity > 0 ? '+' : ''); ?><?php echo e($m->quantity); ?></td>
                                    <td><small><?php echo e($m->note); ?></small></td>
                                    <td><small><?php echo e($m->user?->name); ?></small></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">No stock changes yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $product->name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/catalog/products/show.blade.php ENDPATH**/ ?>