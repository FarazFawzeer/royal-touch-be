<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?php echo e($report['title']); ?></title>
<style>
    @page { margin: 26px 30px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
    h1 { font-size: 17px; margin: 0; color: #5b3e96; }
    .muted { color: #777; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #f1eef6; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
    td { padding: 5px 6px; border-bottom: 1px solid #eee; }
    .r { text-align: right; }
    .total td { font-weight: bold; background: #fafafa; }
    .summary td { border: none; padding: 2px 6px; }
</style></head>
<body>
    <table style="margin-top:0"><tr>
        <td style="border:none; padding:0"><h1><?php echo e($report['title']); ?></h1>
            <div class="muted"><?php echo e(setting('business_name')); ?> · <?php echo e(empty($report['no_dates']) ? $from->format('d M Y').' – '.$to->format('d M Y') : 'As of '.now()->format('d M Y H:i')); ?></div></td>
        <td class="r muted" style="border:none; padding:0">Printed <?php echo e(now()->format('d M Y H:i')); ?></td>
    </tr></table>

    <table class="summary" style="width:auto">
        <?php $__currentLoopData = $report['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($label); ?></td><td class="r"><b><?php echo e($value); ?></b></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </table>

    <table>
        <thead><tr><?php $__currentLoopData = $report['headings']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th class="<?php echo e(in_array($i, $report['money']) ? 'r' : ''); ?>"><?php echo e($h); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr></thead>
        <tbody>
            <?php $__currentLoopData = $report['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr class="<?php echo e(in_array($row[0], ['TOTAL', 'NET PROFIT', 'Gross profit'], true) ? 'total' : ''); ?>">
                    <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <td class="<?php echo e(in_array($i, $report['money']) || is_int($cell) ? 'r' : ''); ?>"><?php echo e(in_array($i, $report['money']) && $cell !== '' ? number_format((float) $cell, 2) : $cell); ?></td>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</body></html>
<?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/reports/pdf.blade.php ENDPATH**/ ?>