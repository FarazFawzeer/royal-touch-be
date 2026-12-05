<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Purchases', 'subtitle' => 'Stock bought from suppliers', 'actions' => '<a href="'.route('admin.purchases.create').'" class="btn btn-primary">New purchase</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-3"><input name="q" class="form-control" placeholder="PO number or supplier invoice" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-3"><select name="supplier" class="form-select"><option value="">All suppliers</option><?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s->id); ?>" <?php if(request('supplier') == $s->id): echo 'selected'; endif; ?>><?php echo e($s->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>" title="From"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>" title="To"></div>
                <div class="col-md-2 d-flex gap-2">
                    <select name="payment" class="form-select"><option value="">All</option><option value="due" <?php if(request('payment') === 'due'): echo 'selected'; endif; ?>>Unpaid</option></select>
                    <button class="btn btn-primary">Go</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Supplier</th><th class="num">Items</th><th class="num">Total</th><th class="num">Paid</th><th>Status</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $purchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr onclick="location='<?php echo e(route('admin.purchases.show', $p)); ?>'" style="cursor:pointer">
                            <td class="fw-medium"><?php echo e($p->reference); ?></td>
                            <td><?php echo e($p->purchase_date->format('d M Y')); ?></td>
                            <td><?php echo e($p->supplier->name); ?><br><small class="text-muted"><?php echo e($p->supplier_invoice_no); ?></small></td>
                            <td class="num"><?php echo e($p->items_count); ?></td>
                            <td class="num"><?php echo e(money($p->total)); ?></td>
                            <td class="num"><?php echo e(money($p->paid_amount)); ?></td>
                            <td><?php echo $__env->make('partials.pay-badge', ['status' => $p->payment_status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No purchases yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($purchases->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Purchases'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/purchases/index.blade.php ENDPATH**/ ?>