<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Expenses', 'subtitle' => 'Daily business costs: rent, salaries, delivery, packaging, ads…'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><?php echo e($editing ? 'Edit expense' : 'Record expense'); ?></h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" action="<?php echo e($editing ? route('admin.expenses.update', $editing) : route('admin.expenses.store')); ?>">
                        <?php echo csrf_field(); ?>
                        <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
                        <div class="row g-2">
                            <div class="col-6 mb-2"><label class="form-label">Date *</label><input type="date" name="expense_date" class="form-control" value="<?php echo e(old('expense_date', $editing?->expense_date?->toDateString() ?? today()->toDateString())); ?>" required></div>
                            <div class="col-6 mb-2"><label class="form-label">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="<?php echo e(old('amount', $editing?->amount)); ?>" required></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Category *</label>
                            <select name="expense_category_id" class="form-select" required>
                                <option value="">Choose</option>
                                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(old('expense_category_id', $editing?->expense_category_id) == $c->id): echo 'selected'; endif; ?>><?php echo e($c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Paid by</label>
                            <select name="payment_method" class="form-select"><?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('payment_method', $editing?->payment_method) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                        </div>
                        <div class="mb-2"><label class="form-label">Description</label><input name="description" class="form-control" maxlength="255" value="<?php echo e(old('description', $editing?->description)); ?>"></div>
                        <div class="mb-3"><label class="form-label">Receipt / bill photo</label><input type="file" name="receipt" class="form-control" accept="image/*,application/pdf"></div>
                        <button class="btn btn-primary w-100"><?php echo e($editing ? 'Save changes' : 'Save expense'); ?></button>
                        <?php if($editing): ?><a href="<?php echo e(route('admin.expenses.index')); ?>" class="btn btn-light w-100 mt-2">Cancel</a><?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Categories</h5></div>
                <div class="card-body">
                    <form method="POST" action="<?php echo e(route('admin.expense-categories.store')); ?>" class="d-flex gap-2 mb-3">
                        <?php echo csrf_field(); ?> <input name="name" class="form-control" placeholder="New category" required><button class="btn btn-light">Add</button>
                    </form>
                    <div class="d-flex flex-wrap gap-1">
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <form method="POST" action="<?php echo e(route('admin.expense-categories.destroy', $c)); ?>" data-confirm="Delete category <?php echo e($c->name); ?>?">
                                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                <span class="badge bg-light text-dark border"><?php echo e($c->name); ?> <button class="btn btn-link btn-sm p-0 ms-1 text-danger" style="font-size:10px">✕</button></span>
                            </form>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form class="row g-2">
                        <div class="col-md-3"><input type="date" name="from" class="form-control" value="<?php echo e($from); ?>"></div>
                        <div class="col-md-3"><input type="date" name="to" class="form-control" value="<?php echo e($to); ?>"></div>
                        <div class="col-md-3"><select name="category" class="form-select"><option value="">All categories</option><?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(request('category') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
                    </form>
                </div>
                <div class="card-body border-bottom">
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <div><small class="text-muted d-block">Total for period</small><span class="fs-4 fw-bold"><?php echo e(money($total)); ?></span></div>
                        <?php $__currentLoopData = $byCategory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="border-start ps-3"><small class="text-muted d-block"><?php echo e($row->category?->name); ?></small><span class="fw-medium"><?php echo e(money($row->total)); ?></span></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Category</th><th>Description</th><th>Paid by</th><th class="num">Amount</th><th></th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $expenses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="text-nowrap"><?php echo e($e->expense_date->format('d M Y')); ?></td>
                                    <td><?php echo e($e->category?->name); ?></td>
                                    <td><?php echo e($e->description); ?> <?php if($e->receipt): ?><a href="<?php echo e(asset($e->receipt)); ?>" target="_blank" class="ms-1" title="Receipt">📎</a><?php endif; ?>
                                        <br><small class="text-muted"><?php echo e($e->creator?->name); ?></small></td>
                                    <td><?php echo e($methods[$e->payment_method] ?? $e->payment_method); ?></td>
                                    <td class="num fw-medium"><?php echo e(money($e->amount)); ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?php echo e(route('admin.expenses.index', array_merge(request()->query(), ['edit' => $e->id]))); ?>" class="btn btn-sm btn-light">Edit</a>
                                        <form method="POST" action="<?php echo e(route('admin.expenses.destroy', $e)); ?>" class="d-inline" data-confirm="Delete this expense?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-soft-danger">✕</button></form>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No expenses in this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer"><?php echo e($expenses->links()); ?></div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Expenses'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/expenses/index.blade.php ENDPATH**/ ?>