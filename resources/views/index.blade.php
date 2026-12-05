@extends('layouts.vertical', ['subtitle' => 'Dashboard'])

@section('content')
    @include('partials.page-header', ['title' => 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.explode(' ', $user->name)[0], 'subtitle' => now()->format('l, d F Y')])

    <div class="row g-3 mb-1">
        @isset($todaySales)
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-primary-subtle text-primary"><iconify-icon icon="solar:wallet-money-outline"></iconify-icon></span>
                    <div><p>Sales today</p><h4>{{ money($todaySales) }}</h4></div>
                </div></div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-success-subtle text-success"><iconify-icon icon="solar:graph-up-outline"></iconify-icon></span>
                    <div><p>Sales this month</p><h4>{{ money($monthSales) }}</h4>
                        <small class="text-muted">Gross profit {{ money($monthGross) }}</small></div>
                </div></div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.invoices.index', ['status' => 'unpaid']) }}" class="card h-100 text-reset"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-warning-subtle text-warning"><iconify-icon icon="solar:bill-list-outline"></iconify-icon></span>
                    <div><p>Wholesale owed to us</p><h4>{{ money($receivable) }}</h4></div>
                </div></a>
            </div>
        @elseif(isset($posToday))
            <div class="col-sm-6 col-xl-3">
                <div class="card h-100"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-primary-subtle text-primary"><iconify-icon icon="solar:cart-large-minimalistic-outline"></iconify-icon></span>
                    <div><p>My shop sales today</p><h4>{{ money($posToday->total) }}</h4><small class="text-muted">{{ $posToday->n }} receipts</small></div>
                </div></div>
            </div>
        @endisset

        @isset($codPending)
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('admin.orders.index', ['cod' => 'pending']) }}" class="card h-100 text-reset"><div class="card-body rt-stat">
                    <span class="rt-stat-icon bg-info-subtle text-info"><iconify-icon icon="solar:hand-money-outline"></iconify-icon></span>
                    <div><p>COD with couriers</p><h4>{{ money($codPending) }}</h4></div>
                </div></a>
            </div>
        @endisset
    </div>

    @isset($orderCounts)
        <div class="row g-3 mb-1">
            @foreach (['pending' => ['New / pending', 'warning', 'solar:inbox-in-outline'], 'confirmed' => ['To pack', 'info', 'solar:box-outline'], 'packed' => ['Ready to send', 'primary', 'solar:box-minimalistic-outline'], 'dispatched' => ['With courier', 'secondary', 'solar:delivery-outline']] as $status => [$label, $color, $icon])
                <div class="col-6 col-xl-3">
                    <a href="{{ route('admin.orders.index', ['status' => $status]) }}" class="card h-100 text-reset"><div class="card-body rt-stat">
                        <span class="rt-stat-icon bg-{{ $color }}-subtle text-{{ $color }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
                        <div><p>{{ $label }}</p><h4>{{ $orderCounts[$status] ?? 0 }}</h4></div>
                    </div></a>
                </div>
            @endforeach
        </div>
    @endisset

    <div class="row g-3">
        @isset($daily)
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Sales — last 30 days</h5>
                        <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-light">Reports</a>
                    </div>
                    <div class="card-body"><div id="salesChart" style="min-height: 300px"></div></div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">This month by channel</h5></div>
                    <div class="card-body">
                        @foreach ($monthChannels as $c)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <div><div class="fw-medium">{{ $c['label'] }}</div><small class="text-muted">{{ $c['count'] }} sales</small></div>
                                <div class="text-end"><div>{{ money($c['revenue']) }}</div><small class="text-success">profit {{ money($c['revenue'] - $c['cost']) }}</small></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endisset

        @isset($recentOrders)
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Latest orders</h5>
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-light">All orders</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <tbody>
                                @forelse ($recentOrders as $o)
                                    <tr onclick="location='{{ route('admin.orders.show', $o) }}'" style="cursor:pointer">
                                        <td><div class="fw-medium">{{ $o->order_no }}</div><small class="text-muted">{{ $o->created_at->diffForHumans() }}</small></td>
                                        <td>{{ $o->customer_name }}<br><small class="text-muted">{{ $o->source_label }}</small></td>
                                        <td class="num">{{ money($o->total) }}</td>
                                        <td><span class="badge bg-{{ $o->status_color }}-subtle text-{{ $o->status_color }}">{{ $o->status_label }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td class="text-center text-muted py-4">No orders yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endisset

        @isset($lowStock)
            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Low stock <span class="badge bg-danger ms-1">{{ $lowStockCount }}</span></h5>
                        <a href="{{ route('admin.stock.low') }}" class="btn btn-sm btn-light">View</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($lowStock as $v)
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-truncate me-2">{{ $v->full_name }}</span>
                                <span class="badge {{ $v->stock_qty <= 0 ? 'bg-danger' : 'bg-warning' }}">{{ $v->stock_qty }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Everything is well stocked.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Expiring ≤ {{ $expiryDays }}d <span class="badge bg-info ms-1">{{ $expiringCount }}</span></h5>
                        <a href="{{ route('admin.stock.expiry') }}" class="btn btn-sm btn-light">View</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($expiring as $b)
                            <li class="list-group-item d-flex justify-content-between">
                                <span class="text-truncate me-2">{{ $b->variant?->full_name }} <small class="text-muted">×{{ $b->qty_remaining }}</small></span>
                                <small class="{{ $b->expiry_date->isPast() ? 'text-danger fw-bold' : 'text-muted' }}">{{ $b->expiry_date->format('d M y') }}</small>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Nothing expiring soon.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endisset
    </div>

    @if (! isset($daily) && ! isset($recentOrders) && ! isset($lowStock) && ! isset($posToday))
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
                const series = [
                    { name: 'Shop (POS)', data: days.map(d => daily[d].pos) },
                    { name: 'Online orders', data: days.map(d => daily[d].orders) },
                    { name: 'Wholesale', data: days.map(d => daily[d].wholesale) },
                ];
                new ApexCharts(document.querySelector('#salesChart'), {
                    chart: { type: 'bar', height: 300, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
                    series,
                    xaxis: { categories: days.map(d => new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })), labels: { rotate: -45, hideOverlappingLabels: true } },
                    yaxis: { labels: { formatter: v => v >= 1000 ? (v / 1000).toFixed(0) + 'k' : v } },
                    dataLabels: { enabled: false },
                    plotOptions: { bar: { columnWidth: '60%', borderRadius: 2 } },
                    colors: ['#7e57c2', '#26a69a', '#ffa726'],
                    legend: { position: 'top' },
                    tooltip: { y: { formatter: v => RT.money(v) } },
                }).render();
            })();
        </script>
    @endisset
@endsection
