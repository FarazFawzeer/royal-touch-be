<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Payments received', 'subtitle' => 'Money received from wholesale customers'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><select name="customer" class="form-select"><option value="">All customers</option><?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(request('customer') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->business_name ?: $c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-3"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>"></div>
                <div class="col-md-3"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Customer</th><th>Invoice</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($p->payment_date->format('d M Y')); ?></td>
                            <td><a href="<?php echo e(route('admin.customers.show', $p->customer)); ?>"><?php echo e($p->customer->business_name ?: $p->customer->name); ?></a></td>
                            <td><?php if($p->invoice): ?><a href="<?php echo e(route('admin.invoices.show', $p->invoice)); ?>"><?php echo e($p->invoice->invoice_no); ?></a><?php else: ?> <span class="text-muted">On account</span><?php endif; ?></td>
                            <td><?php echo e(\App\Models\CustomerPayment::METHODS[$p->method] ?? $p->method); ?></td>
                            <td><?php echo e($p->reference); ?></td>
                            <td class="num fw-medium"><?php echo e(money($p->amount)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($payments->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Payments received'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/payments.blade.php ENDPATH**/ ?>