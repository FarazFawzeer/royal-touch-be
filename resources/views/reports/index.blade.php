@extends('layouts.vertical', ['subtitle' => 'Reports'])

@php
    $revenue = array_sum(array_column($channels, 'revenue'));
    $cost = array_sum(array_column($channels, 'cost'));
    $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp

@section('content')
    @include('partials.page-header', ['title' => 'Reports', 'subtitle' => $from->format('d M Y').' – '.$to->format('d M Y')])

    <div class="card"><div class="card-body">@include('reports.partials.range', ['action' => route('admin.reports.index')])</div></div>

    <div class="row g-3 mb-1">
        @foreach ($profit['summary'] as $label => $value)
            @continue(str_starts_with($label, 'Delivery'))
            <div class="col-sm-6 col-xl">
                <div class="card h-100"><div class="card-body">
                    <p class="text-muted mb-1">{{ $label }}</p>
                    <h4 class="mb-0 {{ $label === 'Net profit' ? (str_contains($value, '-') ? 'text-danger' : 'text-success') : '' }}">{{ $value }}</h4>
                </div></div>
            </div>
        @endforeach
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
                    @foreach ($channels as $c)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between"><span class="fw-medium">{{ $c['label'] }}</span><span>{{ money($c['revenue']) }}</span></div>
                            <div class="progress my-1" style="height:6px"><div class="progress-bar" style="width: {{ $revenue > 0 ? round($c['revenue'] / $revenue * 100) : 0 }}%"></div></div>
                            <small class="text-muted">{{ $c['count'] }} sales · profit {{ money($c['revenue'] - $c['cost']) }}</small>
                        </div>
                    @endforeach
                    <p class="small text-muted mb-0">{{ array_key_last($profit['summary']) }}: {{ end($profit['summary']) }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><h5 class="card-title mb-0">Detailed reports</h5></div>
        <div class="list-group list-group-flush">
            @foreach ($reportTypes as $key => $label)
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <a href="{{ route('admin.reports.show', [$key] + $q) }}" class="fw-medium">{{ $label }}</a>
                    <span class="d-flex gap-1">
                        <a href="{{ route('admin.reports.export', [$key, 'xlsx'] + $q) }}" class="btn btn-sm btn-soft-success">Excel</a>
                        <a href="{{ route('admin.reports.export', [$key, 'pdf'] + $q) }}" class="btn btn-sm btn-soft-danger">PDF</a>
                    </span>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
    <script>
        (function () {
            const daily = @json($daily);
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
@endsection
