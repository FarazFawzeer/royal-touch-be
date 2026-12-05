
<?php
    $presets = [
        'Today' => [today(), today()],
        'Yesterday' => [today()->subDay(), today()->subDay()],
        'Last 7 days' => [today()->subDays(6), today()],
        'This month' => [today()->startOfMonth(), today()],
        'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        'This year' => [today()->startOfYear(), today()],
    ];
?>
<form class="d-flex flex-wrap gap-2 align-items-center" action="<?php echo e($action); ?>">
    <input type="date" name="from" class="form-control" style="width:auto" value="<?php echo e($from->toDateString()); ?>">
    <span>to</span>
    <input type="date" name="to" class="form-control" style="width:auto" value="<?php echo e($to->toDateString()); ?>">
    <button class="btn btn-primary">Show</button>
    <div class="btn-group btn-group-sm flex-wrap">
        <?php $__currentLoopData = $presets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => [$f, $t]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a class="btn btn-light <?php echo e($f->isSameDay($from) && $t->isSameDay($to) ? 'active' : ''); ?>" href="<?php echo e($action); ?>?from=<?php echo e($f->toDateString()); ?>&to=<?php echo e($t->toDateString()); ?>"><?php echo e($label); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</form>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/reports/partials/range.blade.php ENDPATH**/ ?>