<?php ($balance = $customer->balance); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => $customer->business_name ?: $customer->name,
        'subtitle' => collect([$customer->business_name ? $customer->name : null, $customer->phone, $customer->city])->filter()->implode(' · '),
        'actions' => ($customer->type === 'wholesale' ? '<a href="'.route('admin.invoices.create', ['customer' => $customer->id]).'" class="btn btn-primary">New invoice</a>' : '')
            .'<a href="'.route('admin.customers.edit', $customer).'" class="btn btn-light">Edit</a>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row g-3 mb-1">
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Balance owed</p><h4 class="mb-0 <?php echo e($balance > 0 ? 'text-danger' : 'text-success'); ?>"><?php echo e(money($balance)); ?></h4>
            <?php if($balance < 0): ?><small class="text-success">Credit in their favour</small><?php endif; ?></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Credit limit</p><h4 class="mb-0"><?php echo e($customer->credit_limit > 0 ? money($customer->credit_limit) : 'No limit'); ?></h4>
            <?php if($customer->credit_limit > 0 && $balance > $customer->credit_limit): ?><small class="text-danger fw-bold">Over limit</small><?php endif; ?></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total invoiced</p><h4 class="mb-0"><?php echo e(money($customer->invoices()->where('status', '!=', 'void')->sum('total'))); ?></h4></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total paid</p><h4 class="mb-0"><?php echo e(money($customer->payments()->sum('amount'))); ?></h4></div></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <?php if($customer->type === 'wholesale' || $invoices->total()): ?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Invoices</h5></div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead class="table-light"><tr><th>Invoice</th><th>Date</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr onclick="location='<?php echo e(route('admin.invoices.show', $inv)); ?>'" style="cursor:pointer">
                                        <td class="fw-medium"><?php echo e($inv->invoice_no); ?></td>
                                        <td><?php echo e($inv->invoice_date->format('d M Y')); ?></td>
                                        <td class="<?php echo e($inv->is_overdue ? 'text-danger fw-medium' : ''); ?>"><?php echo e($inv->due_date?->format('d M Y') ?? '—'); ?></td>
                                        <td class="num"><?php echo e(money($inv->total)); ?></td>
                                        <td class="num"><?php echo e(money($inv->balance)); ?></td>
                                        <td><?php echo $__env->make('partials.pay-badge', ['status' => $inv->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">No invoices yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer"><?php echo e($invoices->links()); ?></div>
                </div>
            <?php endif; ?>

            <?php if($orders->count()): ?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Online orders</h5></div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <tbody>
                                <?php $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr onclick="location='<?php echo e(route('admin.orders.show', $o)); ?>'" style="cursor:pointer">
                                        <td class="fw-medium"><?php echo e($o->order_no); ?></td><td><?php echo e($o->created_at->format('d M Y')); ?></td><td><?php echo e($o->source_label); ?></td>
                                        <td class="num"><?php echo e(money($o->total)); ?></td>
                                        <td><span class="badge bg-<?php echo e($o->status_color); ?>-subtle text-<?php echo e($o->status_color); ?>"><?php echo e($o->status_label); ?></span></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-xl-4">
            <?php if($customer->type === 'wholesale'): ?>
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Receive payment</h5></div>
                    <div class="card-body">
                        <form method="POST" action="<?php echo e(route('admin.customers.payments', $customer)); ?>">
                            <?php echo csrf_field(); ?>
                            <div class="mb-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="<?php echo e($balance > 0 ? $balance : ''); ?>" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="<?php echo e(today()->toDateString()); ?>" required></div>
                                <div class="col-6"><label class="form-label small">Method</label>
                                    <select name="method" class="form-select"><?php $__currentLoopData = \App\Models\CustomerPayment::METHODS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>"><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                            </div>
                            <div class="mb-2"><label class="form-label small">Apply to</label>
                                <select name="invoice_id" class="form-select">
                                    <option value="">Oldest unpaid invoices first</option>
                                    <?php $__currentLoopData = $openInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($inv->id); ?>"><?php echo e($inv->invoice_no); ?> — <?php echo e(money($inv->balance)); ?> due</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control" placeholder="Cheque / transfer no."></div>
                            <button class="btn btn-success w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payments received</h5></div>
                <ul class="list-group list-group-flush">
                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pay): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><?php echo e($pay->payment_date->format('d M Y')); ?> · <?php echo e(\App\Models\CustomerPayment::METHODS[$pay->method] ?? $pay->method); ?>

                                <br><small class="text-muted"><?php echo e($pay->invoice?->invoice_no ?? 'On account'); ?> <?php echo e($pay->reference); ?></small></span>
                            <span class="text-end"><b><?php echo e(money($pay->amount)); ?></b>
                                <form method="POST" action="<?php echo e(route('admin.payments.destroy', $pay)); ?>" data-confirm="Delete this payment?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-link btn-sm text-danger p-0">delete</button></form>
                            </span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="list-group-item text-muted">No payments yet.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="card"><div class="card-body small">
                <?php if($customer->email): ?><p class="mb-1"><?php echo e($customer->email); ?></p><?php endif; ?>
                <?php if($customer->address): ?><p class="mb-1"><?php echo nl2br(e($customer->address)); ?></p><?php endif; ?>
                <?php if($customer->opening_balance != 0): ?><p class="mb-1">Opening balance: <?php echo e(money($customer->opening_balance)); ?></p><?php endif; ?>
                <?php if($customer->notes): ?><p class="mb-0 text-muted"><?php echo nl2br(e($customer->notes)); ?></p><?php endif; ?>
            </div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $customer->name], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/customers/show.blade.php ENDPATH**/ ?>