@extends('layouts.vertical', ['subtitle' => 'Online orders'])

@section('content')
    @include('partials.page-header', ['title' => 'Online orders', 'subtitle' => 'Website, WhatsApp, social media and phone orders',
        'actions' => '<a href="'.route('admin.orders.create').'" class="btn btn-primary">New order</a>'])


    <div class="card">
        <nav class="rt-filter-tabs">
            <a class="{{ ! request('status') && ! request('cod') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">All</a>
            @foreach (\App\Models\Order::STATUSES as $k => $label)
                <a class="{{ request('status') === $k ? 'active' : '' }}" href="{{ route('admin.orders.index', ['status' => $k]) }}">{{ $label }} <span class="rt-count">{{ $counts[$k] ?? 0 }}</span></a>
            @endforeach
            <a class="rt-filter-aside {{ request('cod') ? 'active' : '' }}" href="{{ route('admin.orders.index', ['cod' => 'pending']) }}">COD to collect: {{ money($codPending) }}</a>
        </nav>
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="cod" value="{{ request('cod') }}">
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Order no, name, phone or tracking no" value="{{ request('q') }}" autocomplete="off"></label>
                <div class="rt-filter-fields">
                    <select name="source" class="form-select"><option value="">All sources</option>@foreach (\App\Models\Order::SOURCES as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select>
                    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Source</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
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
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'view', 'href' => route('admin.orders.show', $o)])
                                @if (! $o->stock_deducted && ! in_array($o->status, ['cancelled', 'returned']))
                                    @include('partials.act', ['do' => 'edit', 'href' => route('admin.orders.edit', $o)])
                                @endif
                                @include('partials.act', ['do' => 'print', 'title' => 'Print packing slip', 'href' => route('admin.orders.slip', $o), 'blank' => true])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5">No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $orders->links() }}</div>
    </div>
@endsection
