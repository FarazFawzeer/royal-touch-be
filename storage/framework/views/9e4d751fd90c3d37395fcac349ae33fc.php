<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Categories', 'subtitle' => 'e.g. Skin Care › Serums, Makeup › Lipstick'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0"><?php echo e($editing ? 'Edit category' : 'Add category'); ?></h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data"
                        action="<?php echo e($editing ? route('admin.categories.update', $editing) : route('admin.categories.store')); ?>">
                        <?php echo csrf_field(); ?>
                        <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Category name</label>
                            <input name="name" class="form-control" value="<?php echo e(old('name', $editing?->name)); ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inside (parent category)</label>
                            <select name="parent_id" class="form-select">
                                <option value="">— Main category —</option>
                                <?php $__currentLoopData = $parents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($editing && $p->id === $editing->id) continue; ?>
                                    <option value="<?php echo e($p->id); ?>" <?php if(old('parent_id', $editing?->parent_id) == $p->id): echo 'selected'; endif; ?>><?php echo e($p->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Image <small class="text-muted">(optional, shown on website)</small></label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" <?php if(old('is_active', $editing?->is_active ?? true)): echo 'checked'; endif; ?>>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                        <button class="btn btn-primary"><?php echo e($editing ? 'Save changes' : 'Add category'); ?></button>
                        <?php if($editing): ?>
                            <a href="<?php echo e(route('admin.categories.index')); ?>" class="btn btn-light">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <form class="d-flex gap-2"><input name="q" class="form-control" placeholder="Search categories" value="<?php echo e(request('q')); ?>"><button class="btn btn-light">Search</button></form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Category</th><th class="num">Products</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo $c->parent ? '<span class="text-muted">'.e($c->parent->name).' › </span>' : ''; ?><span class="fw-medium"><?php echo e($c->name); ?></span></td>
                                    <td class="num"><a href="<?php echo e(route('admin.products.index', ['category' => $c->id])); ?>"><?php echo e($c->products_count); ?></a></td>
                                    <td><?php echo $c->is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary">Hidden</span>'; ?></td>
                                    <td class="text-end table-sm-actions">
                                        <a href="<?php echo e(route('admin.categories.index', ['edit' => $c->id])); ?>" class="btn btn-sm btn-light">Edit</a>
                                        <form method="POST" action="<?php echo e(route('admin.categories.destroy', $c)); ?>" class="d-inline" data-confirm="Delete category <?php echo e($c->name); ?>?">
                                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                            <button class="btn btn-sm btn-soft-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No categories yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer"><?php echo e($categories->links()); ?></div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Categories'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/catalog/categories.blade.php ENDPATH**/ ?>