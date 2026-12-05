@extends('layouts.vertical', ['subtitle' => $order->order_no])

@php
    $next = [
        'pending' => ['confirmed' => 'Confirm order'],
        'confirmed' => ['packed' => 'Mark packed'],
        'packed' => ['dispatched' => 'Hand to courier'],
        'dispatched' => ['delivered' => 'Mark delivered'],
    ][$order->status] ?? [];
    // WhatsApp link: local 07X numbers become 947X (Sri Lanka).
    $wa = preg_replace('/\D/', '', $order->customer_phone);
    if (str_starts_with($wa, '0')) $wa = '94'.substr($wa, 1);
@endphp

@section('content')
    @include('partials.page-header', [
        'title' => 'Order '.$order->order_no,
        'subtitle' => $order->created_at->format('d M Y, h:i A').' · from '.$order->source_label,
        'actions' => '<a href="'.route('admin.orders.slip', $order).'" target="_blank" class="btn btn-light">Print slip</a>'
            .(! $order->stock_deducted && ! in_array($order->status, ['cancelled', 'returned']) ? '<a href="'.route('admin.orders.edit', $order).'" class="btn btn-light">Edit</a>' : ''),
    ])

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-{{ $order->status_color }} fs-14 me-2">{{ $order->status_label }}</span>
                    @foreach ($next as $status => $label)
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-inline">
                            @csrf <input type="hidden" name="status" value="{{ $status }}">
                            <button class="btn btn-primary">{{ $label }} →</button>
                        </form>
                    @endforeach
                    @if (! in_array($order->status, ['cancelled', 'returned', 'delivered']))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-inline" data-confirm="Cancel this order?{{ $order->stock_deducted ? ' Items will go back into stock.' : '' }}">
                            @csrf <input type="hidden" name="status" value="cancelled">
                            <button class="btn btn-soft-danger">Cancel order</button>
                        </form>
                    @endif
                    @if (in_array($order->status, ['dispatched', 'delivered']))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-inline" data-confirm="Mark as returned? Items will go back into stock.">
                            @csrf <input type="hidden" name="status" value="returned">
                            <button class="btn btn-soft-dark">Returned</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->product_name }} @if ($item->variant_name && $item->variant_name !== 'Standard')<span class="text-muted">— {{ $item->variant_name }}</span>@endif
                                        <br><small class="text-muted">{{ $item->variant?->sku }}</small></td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ money($item->unit_price) }}</td>
                                    <td class="num">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end">Items</td><td class="num">{{ money($order->subtotal) }}</td></tr>
                            @if ($order->discount > 0)<tr><td colspan="3" class="text-end">Discount</td><td class="num">− {{ money($order->discount) }}</td></tr>@endif
                            <tr><td colspan="3" class="text-end">Delivery</td><td class="num">{{ money($order->delivery_fee) }}</td></tr>
                            <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="num">{{ money($order->total) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">History</h5></div>
                <div class="card-body">
                    <ul class="timeline-sm">
                        @foreach ($order->logs as $log)
                            <li><b>{{ \App\Models\Order::STATUSES[$log->status] ?? $log->status }}</b>
                                <small class="text-muted"> · {{ $log->created_at->format('d M Y h:i A') }} · {{ $log->user?->name ?? 'Website' }}</small>
                                @if ($log->note)<br><small>{{ $log->note }}</small>@endif</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Customer</h5></div>
                <div class="card-body">
                    <p class="fw-medium mb-1">{{ $order->customer_name }}</p>
                    <p class="mb-1">{{ $order->customer_phone }}
                        <a href="tel:{{ $order->customer_phone }}" class="ms-2">Call</a>
                        <a href="https://wa.me/{{ $wa }}?text={{ urlencode('Hi '.$order->customer_name.', this is '.setting('business_name').' about your order '.$order->order_no.'.') }}" target="_blank" rel="noopener" class="ms-2 text-success">WhatsApp</a>
                    </p>
                    @if ($order->customer_email)<p class="mb-1">{{ $order->customer_email }}</p>@endif
                    <p class="mb-0 text-muted">{!! nl2br(e($order->shipping_address)) !!}@if ($order->city)<br>{{ $order->city }}@endif</p>
                    @if ($order->customer_note)<div class="alert alert-warning mt-3 mb-0 py-2"><small><b>Customer note:</b> {{ $order->customer_note }}</small></div>@endif
                    @if ($order->internal_note)<div class="alert alert-light mt-2 mb-0 py-2"><small><b>Internal:</b> {{ $order->internal_note }}</small></div>@endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payment</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] }}</span>@include('partials.pay-badge', ['status' => $order->payment_status])</div>
                    @if ($order->cod_received_at)
                        <p class="small text-muted mb-0">COD {{ money($order->cod_received) }} received {{ $order->cod_received_at->format('d M Y') }}</p>
                    @endif
                    @if ($order->payment_status === 'unpaid' && ! in_array($order->status, ['cancelled', 'returned']))
                        @if ($order->payment_method === 'cod')
                            <form method="POST" action="{{ route('admin.orders.cod', $order) }}" class="mt-2">
                                @csrf
                                <label class="form-label small">Cash received from courier</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ $order->total }}">
                                    <button class="btn btn-success">COD received</button>
                                </div>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.orders.paid', $order) }}" class="mt-2">@csrf<button class="btn btn-success w-100">Mark as paid</button></form>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Delivery</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $order->status }}">
                        <div class="mb-2"><label class="form-label small">Courier</label>
                            <input name="courier" class="form-control" list="couriers" value="{{ $order->courier }}">
                            <datalist id="couriers">@foreach (['Domex', 'Koombiyo', 'Pronto', 'Prompt Xpress', 'Certis Lanka', 'Sri Lanka Post', 'Own delivery'] as $c)<option value="{{ $c }}">@endforeach</datalist>
                        </div>
                        <div class="mb-2"><label class="form-label small">Tracking / waybill no.</label><input name="tracking_no" class="form-control" value="{{ $order->tracking_no }}"></div>
                        <button class="btn btn-light w-100">Save delivery details</button>
                    </form>
                    @if ($order->delivered_at)<p class="small text-muted mt-2 mb-0">Delivered {{ $order->delivered_at->format('d M Y h:i A') }}</p>@endif
                </div>
            </div>
        </div>
    </div>
@endsection
