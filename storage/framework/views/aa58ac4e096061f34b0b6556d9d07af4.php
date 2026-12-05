<?php ($q = ['from' => $from->toDateString(), 'to' => $to->toDateString()]); ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', [
        'title' => $report['title'],
        'subtitle' => empty($report['no_dates']) ? $from->format('d M Y').' – '.$to->format('d M Y') : 'As of '.now()->format('d M Y, h:i A'),
        'actions' => '<a href="'.route('admin.reports.export', [$type, 'xlsx'] + $q).'" class="btn btn-soft-success">Download Excel</a>'
            .'<a href="'.route('admin.reports.export', [$type, 'pdf'] + $q).'" class="btn btn-soft-danger">Download PDF</a>',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
        <li class="nav-item"><a class="nav-link" href="<?php echo e(route('admin.reports.index', $q)); ?>">← Overview</a></li>
        <?php $__currentLoopData = $reportTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="nav-item"><a class="nav-link <?php echo e($k === $type ? 'active' : ''); ?>" href="<?php echo e(route('admin.reports.show', [$k] + $q)); ?>"><?php echo e($l); ?></a></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>

    <?php if(empty($report['no_dates'])): ?>
        <div class="card"><div class="card-body"><?php echo $__env->make('reports.partials.range', ['action' => route('admin.reports.show', $type)], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div></div>
    <?php endif; ?>

    <div class="row g-3 mb-1">
        <?php $__currentLoopData = $report['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-sm-6 col-xl"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1 small"><?php echo e($label); ?></p><h5 class="mb-0"><?php echo e($value); ?></h5></div></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><?php $__currentLoopData = $report['headings']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th class="<?php echo e(in_array($i, $report['money']) || $i > 0 && is_numeric($report['rows'][0][$i] ?? null) ? 'num' : ''); ?>"><?php echo e($h); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $report['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($isTotal = in_array($row[0], ['TOTAL', 'NET PROFIT', 'Gross profit'], true)); ?>
                        <tr class="<?php echo e($isTotal ? 'fw-bold table-light' : ''); ?>">
                            <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(in_array($i, $report['money'])): ?>
                                    <td class="num <?php echo e(is_numeric($cell) && $cell < 0 ? 'text-danger' : ''); ?>"><?php echo e($cell === '' ? '' : money($cell)); ?></td>
                                <?php else: ?>
                                    <td class="<?php echo e(is_int($cell) ? 'num' : ''); ?>"><?php echo e($cell); ?></td>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="<?php echo e(count($report['headings'])); ?>" class="text-center text-muted py-5">Nothing to show for this period.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => $report['title']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/reports/show.blade.php ENDPATH**/ ?>