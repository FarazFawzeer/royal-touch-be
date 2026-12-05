<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => 'Purchase '.$purchase->reference,
        'subtitle' => $purchase->purchase_date->format('d M Y').' · '.$purchase->supplier->name,
        'actions' => '<button onclick="window.print()" class="btn btn-light no-print">Print</button>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th class="num">Cost each</th><th class="num">Total</th><th class="num">Left</th></tr></thead>
                        <tbody>
                            <?php $__currentLoopData = $purchase->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($item->variant?->full_name); ?><br><small class="text-muted"><?php echo e($item->variant?->sku); ?></small></td>
                                    <td><?php echo e($item->batch_no ?: '—'); ?></td>
                                    <td><?php echo e($item->expiry_date?->format('d M Y') ?? '—'); ?></td>
                                    <td class="num"><?php echo e($item->quantity); ?></td>
                                    <td class="num"><?php echo e(money($item->unit_cost)); ?></td>
                                    <td class="num"><?php echo e(money($item->line_total)); ?></td>
                                    <td class="num text-muted"><?php echo e($item->batch?->qty_remaining ?? 0); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="5" class="text-end">Subtotal</td><td class="num"><?php echo e(money($purchase->subtotal)); ?></td><td></td></tr>
                            <?php if($purchase->discount > 0): ?><tr><td colspan="5" class="text-end">Discount</td><td class="num">− <?php echo e(money($purchase->discount)); ?></td><td></td></tr><?php endif; ?>
                            <?php if($purchase->shipping > 0): ?><tr><td colspan="5" class="text-end">Shipping</td><td class="num"><?php echo e(money($purchase->shipping)); ?></td><td></td></tr><?php endif; ?>
                            <tr class="fw-bold"><td colspan="5" class="text-end">Total</td><td class="num"><?php echo e(money($purchase->total)); ?></td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php if($purchase->notes): ?><div class="card"><div class="card-body"><b>Notes</b><br><?php echo nl2br(e($purchase->notes)); ?></div></div><?php endif; ?>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1"><span>Total</span><b><?php echo e(money($purchase->total)); ?></b></div>
                    <div class="d-flex justify-content-between mb-1"><span>Paid</span><span><?php echo e(money($purchase->paid_amount)); ?></span></div>
                    <div class="d-flex justify-content-between fs-5"><span>Balance</span><b class="<?php echo e($purchase->balance > 0 ? 'text-danger' : 'text-success'); ?>"><?php echo e(money($purchase->balance)); ?></b></div>
                    <div class="mt-2"><?php echo $__env->make('partials.pay-badge', ['status' => $purchase->payment_status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                </div>
                <?php if($purchase->payments->count()): ?>
                    <ul class="list-group list-group-flush">
                        <?php $__currentLoopData = $purchase->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="list-group-item d-flex justify-content-between small"><span><?php echo e($pay->payment_date->format('d M Y')); ?> · <?php echo e(ucwords(str_replace('_', ' ', $pay->method))); ?></span><span><?php echo e(money($pay->amount)); ?></span></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php endif; ?>
            </div>

            <?php if($purchase->balance > 0): ?>
                <div class="card no-print">
                    <div class="card-header"><h5 class="card-title mb-0">Record payment to supplier</h5></div>
                    <div class="card-body">
                        <form method="POST" action="<?php echo e(route('admin.purchases.payments', $purchase)); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="mb-2"><label class="form-label small">Amount</label><input type="number" step="0.01" min="0.01" max="<?php echo e($purchase->balance); ?>" name="amount" class="form-control" value="<?php echo e($purchase->balance); ?>" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="<?php echo e(today()->toDateString()); ?>" required></div>
                                <div class="col-6"><label class="form-label small">Method</label><select name="method" class="form-select"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="cheque">Cheque</option><option value="card">Card</option></select></div>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control" placeholder="Cheque / transfer no."></div>
                            <button class="btn btn-primary w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card no-print"><div class="card-body small text-muted">
                Entered by <?php echo e($purchase->creator?->name ?? '—'); ?> on <?php echo e($purchase->created_at->format('d M Y H:i')); ?>

                <form method="POST" action="<?php echo e(route('admin.purchases.destroy', $purchase)); ?>" class="mt-2" data-confirm="Delete this purchase and remove its stock? Only possible if none of it has been sold.">
                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                    <button class="btn btn-sm btn-soft-danger">Delete purchase</button>
                </form>
            </div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $purchase->reference], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/purchases/show.blade.php ENDPATH**/ ?>