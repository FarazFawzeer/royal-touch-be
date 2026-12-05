<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Adjust stock', 'subtitle' => 'Correct stock after a count, or write off damaged, expired or lost items. To add bought stock, use Buying.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card" style="max-width: 720px">
        <div class="card-body">
            <form method="POST" action="<?php echo e(route('admin.stock.adjust.store')); ?>" id="adjustForm">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="variant_id" id="variant_id" value="<?php echo e(old('variant_id', $variant?->id)); ?>">
                <div class="mb-3">
                    <label class="form-label">Product *</label>
                    <div id="chosen" class="alert alert-light d-flex justify-content-between align-items-center <?php echo e($variant ? '' : 'd-none'); ?>">
                        <span id="chosenName"><?php echo e($variant?->full_name); ?> <small class="text-muted">— <?php echo e($variant?->stock_qty); ?> in stock</small></span>
                        <button type="button" class="btn btn-sm btn-light" id="change">Change</button>
                    </div>
                    <input id="itemSearch" class="form-control <?php echo e($variant ? 'd-none' : ''); ?>" placeholder="Search product, SKU or scan barcode" autocomplete="off">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Change *</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="direction" value="remove" id="dirRemove" <?php if(old('direction', 'remove') === 'remove'): echo 'checked'; endif; ?>>
                            <label class="btn btn-outline-danger" for="dirRemove">− Remove</label>
                            <input type="radio" class="btn-check" name="direction" value="add" id="dirAdd" <?php if(old('direction') === 'add'): echo 'checked'; endif; ?>>
                            <label class="btn btn-outline-success" for="dirAdd">+ Add</label>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3"><label class="form-label">Quantity *</label><input type="number" min="1" name="quantity" class="form-control" value="<?php echo e(old('quantity', 1)); ?>" required></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason *</label>
                    <select name="reason" class="form-select" required>
                        <?php $__currentLoopData = ['Damaged', 'Expired', 'Lost / stolen', 'Stock count correction', 'Free sample / tester', 'Own use', 'Customer return (good condition)', 'Other']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option <?php if(old('reason') === $r): echo 'selected'; endif; ?>><?php echo e($r); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="row" id="addFields">
                    <div class="col-md-6 mb-3"><label class="form-label">Expiry date <small class="text-muted">(when adding)</small></label><input type="date" name="expiry_date" class="form-control" value="<?php echo e(old('expiry_date')); ?>"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Batch no. <small class="text-muted">(when adding)</small></label><input name="batch_no" class="form-control" value="<?php echo e(old('batch_no')); ?>"></div>
                </div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" class="form-control" maxlength="200" value="<?php echo e(old('note')); ?>"></div>
                <p class="small text-muted">Removing takes stock from the batch that expires first.</p>
                <button class="btn btn-primary">Save adjustment</button>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
(function () {
    const search = document.getElementById('itemSearch'), chosen = document.getElementById('chosen');
    RT.itemPicker({ input: search, onSelect: it => {
        document.getElementById('variant_id').value = it.id;
        document.getElementById('chosenName').innerHTML = RT.esc(it.name) + ` <small class="text-muted">— ${it.stock} in stock</small>`;
        chosen.classList.remove('d-none'); search.classList.add('d-none');
    }});
    document.getElementById('change').addEventListener('click', () => { chosen.classList.add('d-none'); search.classList.remove('d-none'); search.focus(); });
    const toggle = () => document.getElementById('addFields').style.display = document.getElementById('dirAdd').checked ? '' : 'none';
    document.querySelectorAll('[name=direction]').forEach(r => r.addEventListener('change', toggle)); toggle();
    document.getElementById('adjustForm').addEventListener('submit', e => {
        if (!document.getElementById('variant_id').value) { e.preventDefault(); alert('Choose a product first.'); }
    });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Adjust stock'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/stock/adjust.blade.php ENDPATH**/ ?>