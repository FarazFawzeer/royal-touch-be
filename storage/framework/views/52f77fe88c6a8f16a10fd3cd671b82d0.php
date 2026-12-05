<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Wholesale invoices', 'subtitle' => 'Outstanding: '.money($outstanding),
        'actions' => '<a href="'.route('admin.invoices.create').'" class="btn btn-primary">New invoice</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <ul class="nav nav-pills mb-3">
        <?php $__currentLoopData = ['' => 'All', 'unpaid' => 'Unpaid', 'partial' => 'Part paid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="nav-item"><a class="nav-link <?php echo e(request('status', '') === $k ? 'active' : ''); ?>" href="<?php echo e(route('admin.invoices.index', array_filter(['status' => $k]))); ?>"><?php echo e($l); ?></a></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <input type="hidden" name="status" value="<?php echo e(request('status')); ?>">
                <div class="col-md-3"><input name="q" class="form-control" placeholder="Invoice no" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-3"><select name="customer" class="form-select"><option value="">All customers</option><?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(request('customer') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->business_name ?: $c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Due</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr onclick="location='<?php echo e(route('admin.invoices.show', $inv)); ?>'" style="cursor:pointer">
                            <td class="fw-medium"><?php echo e($inv->invoice_no); ?></td>
                            <td><?php echo e($inv->customer->business_name ?: $inv->customer->name); ?></td>
                            <td><?php echo e($inv->invoice_date->format('d M Y')); ?></td>
                            <td class="<?php echo e($inv->is_overdue ? 'text-danger fw-medium' : ''); ?>"><?php echo e($inv->due_date?->format('d M Y') ?? '—'); ?></td>
                            <td class="num"><?php echo e(money($inv->total)); ?></td>
                            <td class="num"><?php echo e(money($inv->paid_amount)); ?></td>
                            <td class="num"><?php echo e(money($inv->balance)); ?></td>
                            <td><?php echo $__env->make('partials.pay-badge', ['status' => $inv->status], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php if($inv->is_overdue): ?><span class="badge bg-danger">Overdue</span><?php endif; ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No invoices found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($invoices->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Wholesale invoices'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/wholesale/invoices/index.blade.php ENDPATH**/ ?>