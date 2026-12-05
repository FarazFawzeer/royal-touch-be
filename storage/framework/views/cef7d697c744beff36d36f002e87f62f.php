<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Staff logins', 'subtitle' => 'Each person sees only the areas you give them',
        'actions' => '<a href="'.route('admin.users.create').'" class="btn btn-primary">Add staff login</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Email / phone</th><th>Role</th><th>Can open</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr class="<?php echo e($user->is_active ? '' : 'text-muted'); ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?php echo e($user->image_path ? asset($user->image_path) : asset('images/users/avatar-6.jpg')); ?>" class="avatar-sm rounded-circle" style="object-fit:cover" alt="">
                                    <span class="fw-medium"><?php echo e($user->name); ?></span>
                                </div>
                            </td>
                            <td><?php echo e($user->email); ?><br><small class="text-muted"><?php echo e($user->phone); ?></small></td>
                            <td><?php echo e($user->type); ?></td>
                            <td style="max-width:320px"><small><?php echo e($user->isSuperAdmin() ? 'Everything' : (collect($user->modules())->map(fn ($m) => ucfirst($m))->implode(', ') ?: 'Nothing yet')); ?></small></td>
                            <td><?php echo $user->is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary">Switched off</span>'; ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?php echo e(route('admin.users.edit', $user)); ?>" class="btn btn-sm btn-light">Edit</a>
                                <?php if($user->is_active && ! $user->isSuperAdmin() && ! $user->is(auth()->user())): ?>
                                    <form method="POST" action="<?php echo e(route('admin.users.destroy', $user)); ?>" class="d-inline" data-confirm="Switch off <?php echo e($user->name); ?>'s login? They will not be able to sign in.">
                                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-sm btn-soft-danger">Switch off</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer"><?php echo e($users->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Staff logins'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/admin/users.blade.php ENDPATH**/ ?>