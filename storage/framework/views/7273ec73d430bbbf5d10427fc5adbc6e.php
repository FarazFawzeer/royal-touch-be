
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 mt-2">
    <div>
        <h4 class="mb-0"><?php echo e($title); ?></h4>
        <?php if(isset($subtitle)): ?>
            <p class="text-muted mb-0 small"><?php echo e($subtitle); ?></p>
        <?php endif; ?>
    </div>
    <?php if(isset($actions)): ?>
        <div class="d-flex flex-wrap gap-2"><?php echo $actions; ?></div>
    <?php endif; ?>
</div>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/partials/page-header.blade.php ENDPATH**/ ?>