<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => 'Invoice '.$invoice->invoice_no,
        'subtitle' => ($invoice->customer->business_name ?: $invoice->customer->name).' · '.$invoice->invoice_date->format('d M Y'),
        'actions' => '<a href="'.route('admin.invoices.pdf', $invoice).'" target="_blank" class="btn btn-primary">PDF / Print</a>'
            .'<a href="'.route('admin.customers.show', $invoice->customer).'" class="btn btn-light">Customer account</a>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th>
                            <?php if(auth()->user()->canAccess('reports')): ?><th class="num text-muted">Profit</th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><?php echo e($item->product_name); ?> <?php if($item->variant_name && $item->variant_name !== 'Standard'): ?><span class="text-muted">— <?php echo e($item->variant_name); ?></span><?php endif; ?></td>
                                    <td class="num"><?php echo e($item->quantity); ?></td>
                                    <td class="num"><?php echo e(money($item->unit_price)); ?></td>
                                    <td class="num"><?php echo e(money($item->line_total)); ?></td>
                                    <?php if(auth()->user()->canAccess('reports')): ?><td class="num text-muted"><?php echo e(money($item->line_total - $item->quantity * $item->unit_cost)); ?></td><?php endif; ?>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end">Subtotal</td><td class="num"><?php echo e(money($invoice->subtotal)); ?></td></tr>
                            <?php if($invoice->discount > 0): ?><tr><td colspan="3" class="text-end">Discount</td><td class="num">− <?php echo e(money($invoice->discount)); ?></td></tr><?php endif; ?>
                            <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="num"><?php echo e(money($invoice->total)); ?></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php if($invoice->notes): ?><div class="card"><div class="card-body"><b>Notes</b><br><?php echo nl2br(e($invoice->notes)); ?></div></div><?php endif; ?>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-2"><?php echo $__env->make('partials.pay-badge', ['status' => $invoice->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php if($invoice->is_overdue): ?><span class="badge bg-danger">Overdue</span><?php endif; ?></div>
                    <div class="d-flex justify-content-between mb-1"><span>Total</span><b><?php echo e(money($invoice->total)); ?></b></div>
                    <div class="d-flex justify-content-between mb-1"><span>Paid</span><span><?php echo e(money($invoice->paid_amount)); ?></span></div>
                    <div class="d-flex justify-content-between fs-5"><span>Balance</span><b class="<?php echo e($invoice->balance > 0 ? 'text-danger' : 'text-success'); ?>"><?php echo e(money($invoice->balance)); ?></b></div>
                    <div class="small text-muted mt-2">Due <?php echo e($invoice->due_date?->format('d M Y') ?? '—'); ?></div>
                </div>
                <?php if($invoice->payments->count()): ?>
                    <ul class="list-group list-group-flush">
                        <?php $__currentLoopData = $invoice->payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="list-group-item d-flex justify-content-between small"><span><?php echo e($pay->payment_date->format('d M Y')); ?> · <?php echo e(\App\Models\CustomerPayment::METHODS[$pay->method] ?? $pay->method); ?></span><span><?php echo e(money($pay->amount)); ?></span></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php endif; ?>
            </div>

            <?php if($invoice->balance > 0): ?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Receive payment</h5></div>
                    <div class="card-body">
                        <form method="POST" action="<?php echo e(route('admin.customers.payments', $invoice->customer)); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="invoice_id" value="<?php echo e($invoice->id); ?>">
                            <div class="mb-2"><label class="form-label small">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="<?php echo e($invoice->balance); ?>" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="<?php echo e(today()->toDateString()); ?>" required></div>
                                <div class="col-6"><label class="form-label small">Method</label><select name="method" class="form-select"><?php $__currentLoopData = \App\Models\CustomerPayment::METHODS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>"><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control"></div>
                            <button class="btn btn-success w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card"><div class="card-body small text-muted">
                Created by <?php echo e($invoice->creator?->name ?? '—'); ?> on <?php echo e($invoice->created_at->format('d M Y H:i')); ?>

                <?php if($invoice->status !== 'void'): ?>
                    <form method="POST" action="<?php echo e(route('admin.invoices.void', $invoice)); ?>" class="mt-2" data-confirm="Void this invoice? Its items go back into stock.">
                        <?php echo csrf_field(); ?> <button class="btn btn-sm btn-soft-danger">Void invoice</button>
                    </form>
                <?php endif; ?>
            </div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $invoice->invoice_no], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/invoices/show.blade.php ENDPATH**/ ?>