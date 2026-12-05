<?php ($map = ['paid' => ['success', 'Paid'], 'partial' => ['warning', 'Part paid'], 'unpaid' => ['danger', 'Unpaid'], 'void' => ['secondary', 'Void']]); ?>
<?php ([$c, $l] = $map[$status] ?? ['secondary', ucfirst($status)]); ?>
<span class="badge bg-<?php echo e($c); ?>-subtle text-<?php echo e($c); ?>"><?php echo e($l); ?></span>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/partials/pay-badge.blade.php ENDPATH**/ ?>