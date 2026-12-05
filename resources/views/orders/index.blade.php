@extends('layouts.vertical', ['subtitle' => 'Online orders'])

@section('content')
    @include('partials.page-header', ['title' => 'Online orders', 'subtitle' => 'Website, WhatsApp, social media and phone orders',
        'actions' => '<a href="'.route('admin.orders.create').'" class="btn btn-primary">New order</a>'])

    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
        <li class="nav-item"><a class="nav-link {{ ! request('status') && ! request('cod') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">All</a></li>
        @foreach (\App\Models\Order::STATUSES as $k => $label)
            <li class="nav-item"><a class="nav-link {{ request('status') === $k ? 'active' : '' }}" href="{{ route('admin.orders.index', ['status' => $k]) }}">{{ $label }} <span class="badge bg-light text-dark ms-1">{{ $counts[$k] ?? 0 }}</span></a></li>
        @endforeach
        <li class="nav-item ms-md-auto"><a class="nav-link {{ request('cod') ? 'active' : 'text-info' }}" href="{{ route('admin.orders.index', ['cod' => 'pending']) }}">COD to collect: {{ money($codPending) }}</a></li>
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Order no, name, phone or tracking no" value="{{ request('q') }}"></div>
                <div class="col-md-2"><select name="source" class="form-select"><option value="">All sources</option>@foreach (\App\Models\Order::SOURCES as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Source</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr onclick="location='{{ route('admin.orders.show', $o) }}'" style="cursor:pointer">
                            <td><span class="fw-medium">{{ $o->order_no }}</span><br><small class="text-muted">{{ $o->created_at->format('d M, h:i A') }}</small></td>
                            <td>{{ $o->customer_name }}<br><small class="text-muted">{{ $o->customer_phone }}{{ $o->city ? ' · '.$o->city : '' }}</small></td>
                            <td>{{ $o->source_label }}</td>
                            <td class="num">{{ $o->items_count }}</td>
                            <td class="num">{{ money($o->total) }}</td>
                            <td><small>{{ $o->payment_method === 'cod' ? 'COD' : \App\Models\Order::PAYMENT_METHODS[$o->payment_method] }}</small><br>@include('partials.pay-badge', ['status' => $o->payment_status])</td>
                            <td><span class="badge bg-{{ $o->status_color }}-subtle text-{{ $o->status_color }} fs-12">{{ $o->status_label }}</span>
                                @if ($o->tracking_no)<br><small class="text-muted">{{ $o->courier }} {{ $o->tracking_no }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $orders->links() }}</div>
    </div>
@endsection
