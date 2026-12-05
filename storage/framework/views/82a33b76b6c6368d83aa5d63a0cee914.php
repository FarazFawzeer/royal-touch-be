
<?php ($logo = setting('logo')); ?>
<?php if($logo): ?>
    <img src="<?php echo e(asset($logo)); ?>" alt="<?php echo e(setting('business_name')); ?>" style="max-height: <?php echo e($height ?? 36); ?>px; max-width: 100%;">
<?php else: ?>
    <span class="rt-wordmark" style="font-size: <?php echo e($size ?? 20); ?>px;">
        <span class="rt-crown">♛</span> <?php echo e($short ?? false ? 'RT' : setting('business_name')); ?>

    </span>
<?php endif; ?>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/partials/brand-logo.blade.php ENDPATH**/ ?>