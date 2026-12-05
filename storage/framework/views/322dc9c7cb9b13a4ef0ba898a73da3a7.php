<!DOCTYPE html>
<html lang="en" <?php echo $__env->yieldContent('html-attribute'); ?>>

<head>
    <?php echo $__env->make('layouts.partials/title-meta', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php echo $__env->make('layouts.partials/head-css', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/royal-touch.css')); ?>?v=2">
</head>

<body>
    <div class="app-wrapper">
        <?php echo $__env->make('layouts.partials/sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('layouts.partials/topbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="page-content">
            <div class="container-fluid">
                <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php echo $__env->yieldContent('content'); ?>
            </div>
            <?php echo $__env->make('layouts.partials/footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    <script>
        window.RT_CONFIG = {
            currency: <?php echo json_encode(setting('currency_symbol', 'Rs.'), 512) ?>,
            csrf: <?php echo json_encode(csrf_token(), 15, 512) ?>,
            variantSearchUrl: <?php echo json_encode(route('admin.variants.search'), 15, 512) ?>,
        };
    </script>
    <script src="<?php echo e(asset('js/admin.js')); ?>?v=2"></script>
    <?php echo $__env->make('layouts.partials/vendor-scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/layouts/vertical.blade.php ENDPATH**/ ?>