<?php
    $revenue = array_sum(array_column($channels, 'revenue'));
    $cost = array_sum(array_column($channels, 'cost'));
    $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.page-header', ['title' => 'Reports', 'subtitle' => $from->format('d M Y').' – '.$to->format('d M Y')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="card"><div class="card-body"><?php echo $__env->make('reports.partials.range', ['action' => route('admin.reports.index')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div></div>

    <div class="row g-3 mb-1">
        <?php $__currentLoopData = $profit['summary']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(str_starts_with($label, 'Delivery')) continue; ?>
            <div class="col-sm-6 col-xl">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted mb-1"><?php echo e($label); ?></p>
                    <h4 class="mb-0 <?php echo e($label === 'Net profit' ? (str_contains($value, '-') ? 'text-danger' : 'text-success') : ''); ?>"><?php echo e($value); ?></h4>
                </div></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Daily sales</h5></div>
                <div class="card-body"><div id="dailyChart" style="min-height:300px"></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">By channel</h5></div>
                <div class="card-body">
                    <?php $__currentLoopData = $channels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between"><span class="fw-medium"><?php echo e($c['label']); ?></span><span><?php echo e(money($c['revenue'])); ?></span></div>
                            <div class="progress my-1" style="height:6px"><div class="progress-bar" style="width: <?php echo e($revenue > 0 ? round($c['revenue'] / $revenue * 100) : 0); ?>%"></div></div>
                            <small class="text-muted"><?php echo e($c['count']); ?> sales · profit <?php echo e(money($c['revenue'] - $c['cost'])); ?></small>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <p class="small text-muted mb-0"><?php echo e(array_key_last($profit['summary'])); ?>: <?php echo e(end($profit['summary'])); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h5 class="card-title mb-0">Detailed reports</h5></div>
        <div class="list-group list-group-flush">
            <?php $__currentLoopData = $reportTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="<?php echo e(route('admin.reports.show', [$key] + $q)); ?>" class="fw-medium"><?php echo e($label); ?></a>
                    <span class="d-flex gap-1">
                        <a href="<?php echo e(route('admin.reports.export', [$key, 'xlsx'] + $q)); ?>" class="btn btn-sm btn-soft-success">Excel</a>
                        <a href="<?php echo e(route('admin.reports.export', [$key, 'pdf'] + $q)); ?>" class="btn btn-sm btn-soft-danger">PDF</a>
                    </span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
    <script>
        (function () {
            const daily = <?php echo json_encode($daily, 15, 512) ?>;
            const days = Object.keys(daily);
            new ApexCharts(document.querySelector('#dailyChart'), {
                chart: { type: 'bar', height: 300, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [
                    { name: 'Shop (POS)', data: days.map(d => daily[d].pos) },
                    { name: 'Online orders', data: days.map(d => daily[d].orders) },
                    { name: 'Wholesale', data: days.map(d => daily[d].wholesale) },
                ],
                xaxis: { categories: days.map(d => new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })), labels: { hideOverlappingLabels: true } },
                yaxis: { labels: { formatter: v => v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v } },
                dataLabels: { enabled: false },
                colors: ['#7e57c2', '#26a69a', '#ffa726'],
                legend: { position: 'top' },
                tooltip: { y: { formatter: v => RT.money(v) } },
            }).render();
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'Reports'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/reports/index.blade.php ENDPATH**/ ?>