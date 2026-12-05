<?php
    $variants = old('variants', $product->exists
        ? $product->variants->map(fn ($v) => $v->only(['id', 'name', 'sku', 'barcode', 'retail_price', 'wholesale_price', 'low_stock_threshold', 'is_active']))->all()
        : [['name' => 'Standard', 'low_stock_threshold' => $lowStockDefault, 'is_active' => 1]]);
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => $product->exists ? 'Edit: '.$product->name : 'Add product'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="POST" enctype="multipart/form-data" action="<?php echo e($product->exists ? route('admin.products.update', $product) : route('admin.products.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($product->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Product details</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Product name *</label>
                            <input name="name" class="form-control" value="<?php echo e(old('name', $product->name)); ?>" required placeholder="e.g. Vitamin C Brightening Serum">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Brand</label>
                                <select name="brand_id" class="form-select">
                                    <option value="">— None —</option>
                                    <?php $__currentLoopData = $brands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if(old('brand_id', $product->brand_id) == $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <small><a href="<?php echo e(route('admin.brands.index')); ?>" target="_blank">+ Add a brand</a></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">— None —</option>
                                    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(old('category_id', $product->category_id) == $c->id): echo 'selected'; endif; ?>><?php echo e($c->full_name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <small><a href="<?php echo e(route('admin.categories.index')); ?>" target="_blank">+ Add a category</a></small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Short description <small class="text-muted">(shown on product cards)</small></label>
                            <input name="short_description" class="form-control" maxlength="500" value="<?php echo e(old('short_description', $product->short_description)); ?>">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Full description</label>
                            <textarea name="description" rows="5" class="form-control" placeholder="Benefits, how to use, ingredients..."><?php echo e(old('description', $product->description)); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Sizes / shades &amp; prices</h5>
                            <small class="text-muted">One row per size or shade. Leave SKU empty to create one automatically.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0 small">Called</label>
                            <select name="variant_label" class="form-select form-select-sm" style="width:auto">
                                <?php $__currentLoopData = ['Size', 'Shade', 'Volume', 'Colour', 'Pack', 'Type']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(old('variant_label', $product->variant_label) === $l): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm line-items mb-0" id="variantsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width:130px">Name *</th><th>SKU</th><th>Barcode</th>
                                    <th>Retail price *</th><th>Wholesale price</th><th title="Alert when stock reaches this">Low alert</th>
                                    <?php if (! ($product->exists)): ?><th class="table-info">Opening qty</th><th class="table-info">Cost each</th><th class="table-info">Expiry</th><?php endif; ?>
                                    <th>Active</th><th></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="card-body pt-2">
                        <button type="button" class="btn btn-sm btn-soft-primary" id="addVariant">+ Add size / shade</button>
                        <?php if (! ($product->exists)): ?>
                            <small class="text-muted ms-2">Opening qty is for stock you already have. New stock should be entered through <b>Buying</b>.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Visibility</h5></div>
                    <div class="card-body">
                        <?php $__currentLoopData = [
                            'is_active' => ['Active', 'Can be sold in the shop and in orders'],
                            'show_on_website' => ['Show on website', 'Shown to customers when in stock'],
                            'is_featured' => ['Featured', 'Highlighted on the website home page'],
                            'track_expiry' => ['Track expiry dates', 'Ask for expiry when buying stock'],
                        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$label, $help]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="<?php echo e($field); ?>" value="0">
                                <input class="form-check-input" type="checkbox" name="<?php echo e($field); ?>" value="1" id="<?php echo e($field); ?>" <?php if(old($field, $product->$field)): echo 'checked'; endif; ?>>
                                <label class="form-check-label" for="<?php echo e($field); ?>"><?php echo e($label); ?><br><small class="text-muted"><?php echo e($help); ?></small></label>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Photos</h5></div>
                    <div class="card-body">
                        <?php if($product->image): ?>
                            <img src="<?php echo e($product->image_url); ?>" class="thumb-lg mb-2" alt="">
                        <?php endif; ?>
                        <label class="form-label">Main photo</label>
                        <input type="file" name="image" class="form-control mb-3" accept="image/*">

                        <label class="form-label">More photos</label>
                        <input type="file" name="gallery[]" class="form-control" accept="image/*" multiple>

                        <?php if($product->exists && $product->images->count()): ?>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <?php $__currentLoopData = $product->images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <label class="text-center small">
                                        <img src="<?php echo e($img->url); ?>" class="thumb d-block mb-1" alt="">
                                        <input type="checkbox" name="remove_images[]" value="<?php echo e($img->id); ?>"> remove
                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-lg"><?php echo e($product->exists ? 'Save changes' : 'Save product'); ?></button>
                    <a href="<?php echo e($product->exists ? route('admin.products.show', $product) : route('admin.products.index')); ?>" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </form>

    <?php if($product->exists): ?>
        <form method="POST" action="<?php echo e(route('admin.products.destroy', $product)); ?>" class="mt-3 text-end" data-confirm="Remove this product? Sales history is kept.">
            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
            <button class="btn btn-sm btn-soft-danger">Remove product</button>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
(function () {
    const isNew = <?php echo json_encode(! $product->exists, 15, 512) ?>;
    const lowDefault = <?php echo json_encode($lowStockDefault, 15, 512) ?>;
    const tbody = document.querySelector('#variantsTable tbody');
    let idx = 0;

    function addRow(v = {}) {
        const i = idx++;
        const tr = document.createElement('tr');
        const val = k => RT.esc(v[k] ?? '');
        tr.innerHTML = `
            <td>${v.id ? `<input type="hidden" name="variants[${i}][id]" value="${val('id')}">` : ''}
                <input name="variants[${i}][name]" class="form-control form-control-sm" value="${val('name')}" required placeholder="50ml / Shade 02"></td>
            <td><input name="variants[${i}][sku]" class="form-control form-control-sm" value="${val('sku')}" placeholder="auto"></td>
            <td><input name="variants[${i}][barcode]" class="form-control form-control-sm" value="${val('barcode')}" placeholder="scan"></td>
            <td><input name="variants[${i}][retail_price]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('retail_price')}" required></td>
            <td><input name="variants[${i}][wholesale_price]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('wholesale_price')}"></td>
            <td><input name="variants[${i}][low_stock_threshold]" type="number" min="0" class="form-control form-control-sm" style="min-width:60px" value="${v.low_stock_threshold ?? lowDefault}"></td>
            ${isNew ? `
            <td class="table-info"><input name="variants[${i}][opening_qty]" type="number" min="0" class="form-control form-control-sm" value="${val('opening_qty')}"></td>
            <td class="table-info"><input name="variants[${i}][opening_cost]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('opening_cost')}"></td>
            <td class="table-info"><input name="variants[${i}][opening_expiry]" type="date" class="form-control form-control-sm" value="${val('opening_expiry')}"></td>` : ''}
            <td class="text-center"><input type="hidden" name="variants[${i}][is_active]" value="0">
                <input type="checkbox" class="form-check-input" name="variants[${i}][is_active]" value="1" ${(v.is_active ?? 1) == 1 ? 'checked' : ''}></td>
            <td><button type="button" class="btn btn-sm btn-soft-danger remove-row" title="Remove">✕</button></td>`;
        tbody.appendChild(tr);
    }

    (<?php echo json_encode(array_values($variants), 15, 512) ?>).forEach(addRow);
    document.getElementById('addVariant').addEventListener('click', () => addRow({ low_stock_threshold: lowDefault, is_active: 1 }));
    tbody.addEventListener('click', e => {
        if (e.target.closest('.remove-row')) {
            if (tbody.rows.length === 1) return alert('A product needs at least one size / shade.');
            e.target.closest('tr').remove();
        }
    });
    // Stop a barcode scanner's Enter key from submitting the form.
    tbody.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $product->exists ? 'Edit product' : 'Add product'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/catalog/products/form.blade.php ENDPATH**/ ?>