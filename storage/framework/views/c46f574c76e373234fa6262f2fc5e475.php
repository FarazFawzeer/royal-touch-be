<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => $supplier->name,
        'subtitle' => collect([$supplier->contact_person, $supplier->phone, $supplier->email])->filter()->implode(' · '),
        'actions' => '<a href="'.route('admin.purchases.create', ['supplier' => $supplier->id]).'" class="btn btn-primary">New purchase</a><a href="'.route('admin.suppliers.edit', $supplier).'" class="btn btn-light">Edit</a>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row g-3 mb-1">
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total bought</p><h4 class="mb-0"><?php echo e(money($supplier->purchases()->sum('total'))); ?></h4></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total paid</p><h4 class="mb-0"><?php echo e(money($supplier->purchases()->sum('paid_amount'))); ?></h4></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">We still owe</p><h4 class="mb-0 <?php echo e($supplier->balance_due > 0 ? 'text-danger' : 'text-success'); ?>"><?php echo e(money($supplier->balance_due)); ?></h4></div></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Purchases</h5></div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Their invoice</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $purchases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr onclick="location='<?php echo e(route('admin.purchases.show', $p)); ?>'" style="cursor:pointer">
                                    <td class="fw-medium"><?php echo e($p->reference); ?></td><td><?php echo e($p->purchase_date->format('d M Y')); ?></td><td><?php echo e($p->supplier_invoice_no); ?></td>
                                    <td class="num"><?php echo e(money($p->total)); ?></td>
                                    <td class="num <?php echo e($p->balance > 0 ? 'text-danger' : 'text-success'); ?>"><?php echo e(money($p->balance)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No purchases yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer"><?php echo e($purchases->links()); ?></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payments made</h5></div>
                <ul class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?php echo e($pay->payment_date->format('d M Y')); ?><br><small class="text-muted"><?php echo e(ucwords(str_replace('_', ' ', $pay->method))); ?> <?php echo e($pay->reference); ?></small></span>
                            <b><?php echo e(money($pay->amount)); ?></b>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="list-group-item text-muted">No payments yet.</li>
                    <?php endif; ?>
                </ul>
            </div>
            <?php if($supplier->address || $supplier->notes): ?>
                <div class="card"><div class="card-body small">
                    <?php if($supplier->address): ?><p class="mb-2"><b>Address</b><br><?php echo nl2br(e($supplier->address)); ?></p><?php endif; ?>
                    <?php if($supplier->notes): ?><p class="mb-0"><b>Notes</b><br><?php echo nl2br(e($supplier->notes)); ?></p><?php endif; ?>
                </div></div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $supplier->name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/purchases/suppliers/show.blade.php ENDPATH**/ ?>