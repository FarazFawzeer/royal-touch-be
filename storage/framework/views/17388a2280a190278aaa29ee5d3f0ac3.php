<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Shop sales history', 'actions' => '<a href="'.route('admin.pos.index').'" class="btn btn-primary">New sale</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Receipt no" value="<?php echo e(request('q')); ?>"></div>
                <div class="col-md-3"><input type="date" name="from" class="form-control" value="<?php echo e(request('from')); ?>"></div>
                <div class="col-md-3"><input type="date" name="to" class="form-control" value="<?php echo e(request('to')); ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th class="num">Items</th><th>Payment</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $sales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="<?php echo e($s->status === 'void' ? 'text-decoration-line-through text-muted' : ''); ?>">
                            <td class="fw-medium"><?php echo e($s->sale_no); ?> <?php if($s->status === 'void'): ?><span class="badge bg-secondary">Void</span><?php endif; ?></td>
                            <td><?php echo e($s->created_at->format('d M Y h:i A')); ?></td>
                            <td><?php echo e($s->cashier?->name); ?></td>
                            <td class="num"><?php echo e($s->items_count); ?></td>
                            <td><?php echo e(['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Transfer'][$s->payment_method] ?? $s->payment_method); ?></td>
                            <td class="num"><?php echo e(money($s->total)); ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?php echo e(route('admin.pos.receipt', $s)); ?>" target="_blank" class="btn btn-sm btn-light">Receipt</a>
                                <?php if($s->status !== 'void' && auth()->user()->canAccess('reports')): ?>
                                    <form method="POST" action="<?php echo e(route('admin.pos.void', $s)); ?>" class="d-inline" data-confirm="Void receipt <?php echo e($s->sale_no); ?>? Items go back into stock.">
                                        <?php echo csrf_field(); ?> <button class="btn btn-sm btn-soft-danger">Void</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No sales found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($sales->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Shop sales'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/pos/sales.blade.php ENDPATH**/ ?>