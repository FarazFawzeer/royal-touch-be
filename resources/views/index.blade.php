@extends('layouts.vertical', ['subtitle' => 'Dashboard'])

@php
    // % change helper for the KPI chips
    $delta = function ($now, $before) {
        if ($before <= 0) return $now > 0 ? ['up', 'New'] : null;
        $p = ($now - $before) / $before * 100;
        return [$p >= 0 ? 'up' : 'down', ($p >= 0 ? '+' : '').number_format($p, 0).'%'];
    };

    $kpis = [];
    if (isset($todaySales)) {
        $kpis[] = ['label' => 'Sales today', 'value' => money($todaySales), 'icon' => 'solar:wallet-money-bold-duotone', 'tone' => 'emerald',
            'delta' => $delta($todaySales, $yesterdaySales), 'note' => 'vs yesterday'];
        $kpis[] = ['label' => 'Sales this month', 'value' => money($monthSales), 'icon' => 'solar:graph-up-bold-duotone', 'tone' => 'gold',
            'delta' => $delta($monthSales, $lastMonthSales), 'note' => 'vs last month', 'spark' => true];
        $margin = $monthSales > 0 ? round($monthGross / $monthSales * 100) : 0;
        $kpis[] = ['label' => 'Profit this month', 'value' => money($monthGross), 'icon' => 'solar:pie-chart-2-bold-duotone', 'tone' => 'sky',
            'delta' => $delta($monthGross, $lastMonthGross), 'note' => $margin.'% margin'];
        $collect = $receivable + ($codPending ?? 0);
        $kpis[] = ['label' => 'To collect', 'value' => money($collect), 'icon' => 'solar:hand-money-bold-duotone', 'tone' => 'rose',
            'url' => route('admin.invoices.index', ['status' => 'unpaid']),
            'note' => 'Wholesale '.money($receivable).(isset($codPending) ? ' · COD '.money($codPending) : '')];
    } else {
        if (isset($posToday)) {
            $kpis[] = ['label' => 'My shop sales today', 'value' => money($posToday->total), 'icon' => 'solar:cart-large-minimalistic-bold-duotone', 'tone' => 'emerald', 'note' => $posToday->n.' receipts'];
        }
        if (isset($orderCounts)) {
            $kpis[] = ['label' => 'Orders waiting', 'value' => ($orderCounts['pending'] ?? 0) + ($orderCounts['confirmed'] ?? 0), 'icon' => 'solar:delivery-bold-duotone', 'tone' => 'gold',
                'url' => route('admin.orders.index', ['status' => 'pending']), 'note' => 'to confirm or pack'];
        }
        if (isset($lowStockCount)) {
            $kpis[] = ['label' => 'Low stock items', 'value' => $lowStockCount, 'icon' => 'solar:box-minimalistic-bold-duotone', 'tone' => 'rose',
                'url' => route('admin.stock.low'), 'note' => $expiringCount.' batches expiring soon'];
        }
    }
    $kpiCol = match (count($kpis)) { 1 => 'col-12', 2 => 'col-sm-6', 3 => 'col-sm-6 col-xl-4', default => 'col-6 col-xl-3' };
@endphp

@section('content')
    {{-- Greeting --}}
    <div class="rt-hero rt-hero-compact">
        <img class="rt-hero-emblem" src="{{ asset('images/brand/logo-mark.png') }}" alt="">
        <div>
            <p class="rt-hero-date">{{ now()->format('l, d F Y') }}</p>
            <h3>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ explode(' ', $user->name)[0] }}</h3>
        </div>
        <div class="rt-hero-actions">
            @if ($user->canAccess('pos'))
                <a href="{{ route('admin.pos.index') }}" class="btn btn-hero-gold"><iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon> New sale</a>
            @endif
            @if ($user->canAccess('orders'))
                <a href="{{ route('admin.orders.create') }}" class="btn btn-hero"><iconify-icon icon="solar:add-circle-outline"></iconify-icon> New order</a>
            @endif
            @if ($user->canAccess('purchases'))
                <a href="{{ route('admin.purchases.create') }}" class="btn btn-hero d-none d-md-inline-flex"><iconify-icon icon="solar:bag-4-outline"></iconify-icon> Receive stock</a>
            @endif
        </div>
    </div>

    {{-- One row of key numbers --}}
    @if (count($kpis))
        <div class="row g-3 mb-1">
            @foreach ($kpis as $k)
                <div class="{{ $kpiCol }}">
                    <{!! isset($k['url']) ? 'a href="'.e($k['url']).'"' : 'div' !!} class="card rt-kpi rt-kpi-{{ $k['tone'] }} h-100 text-reset">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="rt-kpi-label">{{ $k['label'] }}</span>
                                <span class="rt-kpi-icon"><iconify-icon icon="{{ $k['icon'] }}"></iconify-icon></span>
                            </div>
                            <div class="rt-kpi-value">{{ $k['value'] }}</div>
                            <div class="rt-kpi-foot">
                                @if (! empty($k['delta']))
                                    <span class="rt-delta rt-delta-{{ $k['delta'][0] }}">
                                        <iconify-icon icon="solar:arrow-{{ $k['delta'][0] === 'up' ? 'right-up' : 'right-down' }}-linear"></iconify-icon>{{ $k['delta'][1] }}
                                    </span>
                                @endif
                                <span class="text-truncate">{{ $k['note'] ?? '' }}</span>
                            </div>
                            @if (! empty($k['spark']))
                                <div id="kpiSpark" class="rt-kpi-spark"></div>
                            @endif
                        </div>
                    </{!! isset($k['url']) ? 'a' : 'div' !!}>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-3">
        {{-- Sales trend + channel split --}}
        @isset($daily)
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Sales trend</h5>
                            <small class="text-muted">Last 30 days, by channel</small>
                        </div>
                        <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light">Full reports</a>
                    </div>
                    <div class="card-body pt-2"><div id="salesChart"></div></div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Where sales come from</h5>
                        <small class="text-muted">This month</small>
                    </div>
                    <div class="card-body">
                        <div id="channelChart"></div>
                        <div class="mt-2">
                            @foreach ($monthChannels as $key => $c)
                                <div class="rt-legend-row">
                                    <span class="rt-dot rt-dot-{{ $key }}"></span>
                                    <span class="flex-grow-1">{{ $c['label'] }} <small class="text-muted">· {{ $c['count'] }}</small></span>
                                    <span class="fw-semibold">{{ money($c['revenue']) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endisset

        {{-- Online order pipeline + latest orders --}}
        @isset($recentOrders)
            <div class="{{ isset($daily) ? 'col-xl-5 col-md-6' : 'col-xl-7' }} order-xl-0">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Online orders</h5>
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light">All orders</a>
                    </div>
                    <div class="rt-pipeline">
                        @foreach (['pending' => ['New', 'solar:inbox-in-outline'], 'confirmed' => ['To pack', 'solar:box-outline'], 'packed' => ['Ready', 'solar:box-minimalistic-outline'], 'dispatched' => ['With courier', 'solar:delivery-outline']] as $status => [$label, $icon])
                            <a href="{{ route('admin.orders.index', ['status' => $status]) }}" class="rt-pipe-step {{ ($orderCounts[$status] ?? 0) > 0 && $status === 'pending' ? 'is-hot' : '' }}">
                                <iconify-icon icon="{{ $icon }}"></iconify-icon>
                                <strong>{{ $orderCounts[$status] ?? 0 }}</strong>
                                <span>{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($recentOrders->take(5) as $o)
                            <a href="{{ route('admin.orders.show', $o) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                <span class="rt-avatar">{{ mb_strtoupper(mb_substr($o->customer_name, 0, 1)) }}</span>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="d-block fw-semibold text-truncate">{{ $o->customer_name }}</span>
                                    <small class="text-muted">{{ $o->order_no }} · {{ $o->created_at->diffForHumans(null, true) }} ago</small>
                                </span>
                                <span class="text-end flex-shrink-0">
                                    <span class="d-block fw-semibold text-nowrap">{{ money($o->total) }}</span>
                                    <span class="badge bg-{{ $o->status_color }}-subtle text-{{ $o->status_color }}">{{ $o->status_label }}</span>
                                </span>
                            </a>
                        @empty
                            <li class="list-group-item text-muted text-center py-4">No orders yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset

        {{-- Best sellers --}}
        @isset($topProducts)
            <div class="col-xl-4 col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Best sellers</h5>
                        <small class="text-muted">This month, by sales value</small>
                    </div>
                    <div class="card-body">
                        @forelse ($topProducts as $i => $p)
                            @php($max = max(1, $topProducts[0]['revenue']))
                            <div class="rt-bar-row">
                                <div class="d-flex justify-content-between gap-2 mb-1">
                                    <span class="text-truncate"><span class="rt-rank">{{ $i + 1 }}</span>{{ $p['name'] }}</span>
                                    <span class="fw-semibold text-nowrap">{{ money($p['revenue']) }}</span>
                                </div>
                                <div class="progress" style="height: 7px"><div class="progress-bar" style="width: {{ round($p['revenue'] / $max * 100) }}%"></div></div>
                                <small class="text-muted">{{ $p['qty'] }} sold</small>
                            </div>
                        @empty
                            <div class="rt-empty py-4"><iconify-icon icon="solar:chart-2-outline"></iconify-icon><p class="mb-0 mt-2">No sales yet this month.</p></div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endisset

        {{-- Stock alerts (low stock / expiring) in one card --}}
        @isset($lowStock)
            <div class="{{ isset($daily) ? 'col-xl-3' : 'col-xl-5' }} col-md-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Stock alerts</h5>
                    </div>
                    <div class="px-3 pt-3">
                        <ul class="nav nav-pills rt-seg" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabLow" type="button">Low <span class="badge bg-danger-subtle text-danger ms-1">{{ $lowStockCount }}</span></button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabExp" type="button">Expiring <span class="badge bg-warning-subtle text-warning ms-1">{{ $expiringCount }}</span></button></li>
                        </ul>
                    </div>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabLow">
                            <ul class="list-group list-group-flush">
                                @forelse ($lowStock->take(6) as $v)
                                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-truncate small">{{ $v->full_name }}</span>
                                        <span class="badge {{ $v->stock_qty <= 0 ? 'bg-danger' : 'bg-warning-subtle text-warning' }}">{{ $v->stock_qty <= 0 ? 'Out' : $v->stock_qty.' left' }}</span>
                                    </li>
                                @empty
                                    <li class="list-group-item text-muted small">Everything is well stocked.</li>
                                @endforelse
                            </ul>
                            <div class="p-3 pt-2"><a href="{{ route('admin.stock.low') }}" class="small fw-semibold">See all low stock →</a></div>
                        </div>
                        <div class="tab-pane fade" id="tabExp">
                            <ul class="list-group list-group-flush">
                                @forelse ($expiring->take(6) as $b)
                                    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-truncate small">{{ $b->variant?->full_name }} <span class="text-muted">×{{ $b->qty_remaining }}</span></span>
                                        <small class="text-nowrap {{ $b->expiry_date->isPast() ? 'text-danger fw-bold' : 'text-muted' }}">{{ $b->expiry_date->format('d M y') }}</small>
                                    </li>
                                @empty
                                    <li class="list-group-item text-muted small">Nothing expiring in {{ $expiryDays }} days.</li>
                                @endforelse
                            </ul>
                            <div class="p-3 pt-2"><a href="{{ route('admin.stock.expiry') }}" class="small fw-semibold">See all expiring →</a></div>
                        </div>
                    </div>
                </div>
            </div>
        @endisset
    </div>

    @if (! count($kpis) && ! isset($daily) && ! isset($recentOrders) && ! isset($lowStock))
        <div class="card"><div class="card-body text-center py-5 text-muted">
            Your login does not have any areas yet. Ask the owner to give you access.
        </div></div>
    @endif
@endsection

@section('scripts')
    @isset($daily)
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
        <script>
            (function () {
                const daily = @json($daily);
                const days = Object.keys(daily);
                const C = { pos: '#13735f', orders: '#c9a043', wholesale: '#5b8fd1' };
                const short = v => v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : v >= 1000 ? Math.round(v / 1000) + 'k' : v;
                const grid = 'rgba(134, 150, 144, .18)';
                const label = '#869690';
                const base = { fontFamily: 'inherit', toolbar: { show: false }, foreColor: label };

                new ApexCharts(document.querySelector('#salesChart'), {
                    chart: { ...base, type: 'area', height: window.innerWidth < 768 ? 240 : 310, zoom: { enabled: false } },
                    series: [
                        { name: 'Shop (POS)', data: days.map(d => [new Date(d + 'T00:00').getTime(), daily[d].pos]) },
                        { name: 'Online orders', data: days.map(d => [new Date(d + 'T00:00').getTime(), daily[d].orders]) },
                        { name: 'Wholesale', data: days.map(d => [new Date(d + 'T00:00').getTime(), daily[d].wholesale]) },
                    ],
                    colors: [C.pos, C.orders, C.wholesale],
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: { type: 'gradient', gradient: { opacityFrom: .22, opacityTo: 0 } },
                    dataLabels: { enabled: false },
                    grid: { borderColor: grid, strokeDashArray: 4, padding: { left: 6, right: 6 } },
                    xaxis: { type: 'datetime', labels: { datetimeUTC: false, format: 'd MMM' }, axisBorder: { show: false }, axisTicks: { show: false } },
                    yaxis: { labels: { formatter: short } },
                    legend: { position: 'top', horizontalAlign: 'left', markers: { radius: 12 } },
                    tooltip: { shared: true, x: { format: 'ddd, d MMM' }, y: { formatter: v => RT.money(v) } },
                }).render();

                const ch = @json($monthChannels);
                const vals = [ch.pos.revenue, ch.orders.revenue, ch.wholesale.revenue];
                new ApexCharts(document.querySelector('#channelChart'), {
                    chart: { ...base, type: 'donut', height: 230 },
                    series: vals,
                    labels: ['Shop (POS)', 'Online orders', 'Wholesale'],
                    colors: [C.pos, C.orders, C.wholesale],
                    legend: { show: false },
                    dataLabels: { enabled: false },
                    stroke: { width: 3, colors: ['transparent'] },
                    plotOptions: { pie: { donut: { size: '74%', labels: { show: true,
                        value: { fontSize: '16px', fontWeight: 700, formatter: v => RT.money(+v) },
                        total: { show: true, label: 'Total', color: label, formatter: w => RT.money(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
                    tooltip: { y: { formatter: v => RT.money(v) } },
                }).render();

                const spark = document.querySelector('#kpiSpark');
                if (spark) {
                    new ApexCharts(spark, {
                        chart: { type: 'area', height: 46, sparkline: { enabled: true } },
                        series: [{ name: 'Sales', data: days.map(d => daily[d].pos + daily[d].orders + daily[d].wholesale) }],
                        colors: ['#c9a043'], stroke: { curve: 'smooth', width: 2 },
                        fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: 0 } },
                        tooltip: { x: { show: false }, y: { formatter: v => RT.money(v) } },
                    }).render();
                }
            })();
        </script>
    @endisset
@endsection
