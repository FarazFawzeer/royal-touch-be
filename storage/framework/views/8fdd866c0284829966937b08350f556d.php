<?php ($ticked = old('permissions', $user->exists ? $user->modules() : (\App\Models\User::ROLE_DEFAULTS[$user->type] ?? []))); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => $user->exists ? 'Edit '.$user->name : 'Add staff login'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="POST" enctype="multipart/form-data" action="<?php echo e($user->exists ? route('admin.users.update', $user) : route('admin.users.store')); ?>">
        <?php echo csrf_field(); ?>
        <?php if($user->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
        <div class="row">
            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Login details</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Full name *</label><input name="name" class="form-control" value="<?php echo e(old('name', $user->name)); ?>" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?php echo e(old('phone', $user->phone)); ?>"></div>
                            <div class="col-12 mb-3"><label class="form-label">Email (used to log in) *</label><input type="email" name="email" class="form-control" value="<?php echo e(old('email', $user->email)); ?>" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Password <?php echo e($user->exists ? '' : '*'); ?></label><input type="password" name="password" class="form-control" autocomplete="new-password" <?php echo e($user->exists ? '' : 'required'); ?> placeholder="<?php echo e($user->exists ? 'Leave empty to keep' : 'At least 8 characters'); ?>"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Repeat password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
                            <div class="col-12 mb-3"><label class="form-label">Photo</label><input type="file" name="image_path" class="form-control" accept="image/*"></div>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" <?php if(old('is_active', $user->is_active)): echo 'checked'; endif; ?>>
                            <label class="form-check-label" for="is_active">Login is active</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Role &amp; access</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <select name="type" id="type" class="form-select" required>
                                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($type); ?>" <?php if(old('type', $user->type) === $type): echo 'selected'; endif; ?>><?php echo e($type); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <small class="text-muted">Choosing a role ticks its usual areas. You can change the ticks.</small>
                        </div>
                        <div id="ownerNote" class="alert alert-info py-2 small">Super Admin (owner) can open everything, including staff logins and settings.</div>
                        <div id="modules">
                            <?php $__currentLoopData = \App\Models\User::MODULES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="form-check mb-1">
                                    <input class="form-check-input module" type="checkbox" name="permissions[]" value="<?php echo e($key); ?>" id="m_<?php echo e($key); ?>" <?php if(in_array($key, $ticked)): echo 'checked'; endif; ?>>
                                    <label class="form-check-label" for="m_<?php echo e($key); ?>"><?php echo e($label); ?></label>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100"><?php echo e($user->exists ? 'Save changes' : 'Create login'); ?></button>
                <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-light w-100 mt-2">Cancel</a>
            </div>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
(function () {
    const defaults = <?php echo json_encode(\App\Models\User::ROLE_DEFAULTS, 15, 512) ?>;
    const sel = document.getElementById('type');
    let first = true;
    function apply() {
        const owner = sel.value === 'Super Admin';
        document.getElementById('ownerNote').style.display = owner ? '' : 'none';
        document.querySelectorAll('.module').forEach(cb => {
            cb.disabled = owner;
            if (owner) cb.checked = true;
            else if (!first) cb.checked = (defaults[sel.value] || []).includes(cb.value);
        });
        first = false;
    }
    sel.addEventListener('change', apply);
    apply();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $user->exists ? 'Edit staff login' : 'Add staff login'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/admin/create.blade.php ENDPATH**/ ?>