<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Invoice {{ $order->order_no }} | {{ setting('business_name', config('app.name')) }}</title>
@include('documents.print-head')
@include('documents.styles')
<style>
    /* Screen: show the A4 sheet on a soft background. Print: just the sheet. */
    @page { size: A4; margin: 14mm 14mm 16mm; }
    html { background: #eef1ef; }
    .sheet { background: #fff; width: 210mm; min-height: 297mm; margin: 24px auto; padding: 14mm; box-shadow: 0 6px 28px rgba(16, 48, 42, .12); }
    .toolbar { width: 210mm; margin: 20px auto 0; text-align: right; }
    .toolbar button { font: inherit; font-size: 12px; padding: 8px 16px; border-radius: 6px; border: 1px solid #c9d1ce; background: #fff; color: #1b1f1e; cursor: pointer; margin-left: 6px; }
    .toolbar .primary { background: #13735f; border-color: #13735f; color: #fff; }
    .collect { margin-top: 18px; border: 1.5px solid #1b1f1e; padding: 10px 14px; }
    .collect .k { font-size: 10px; letter-spacing: .8px; text-transform: uppercase; color: #4d5452; }
    .collect .v { font-size: 18px; font-weight: bold; color: #1b1f1e; }
    @media screen and (max-width: 820px) { .sheet, .toolbar { width: auto; margin: 12px; } .sheet { padding: 18px; min-height: 0; } }
    @media print {
        html { background: #fff; }
        .toolbar { display: none; }
        .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        .items thead th, .totals .due td, .sub thead th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body onload="window.print()">
@php
    $cur = setting('currency_symbol', 'Rs.');
    $m = fn ($v) => number_format((float) $v, 2);
    $logo = setting('logo') ? asset(setting('logo')) : asset('images/brand/logo-on-white.png');
    $isCod = $order->payment_method === 'cod';
    $paid = $order->payment_status === 'paid' || ($isCod && $order->cod_received);
    $closed = in_array($order->status, ['cancelled', 'returned']);
    $due = ($paid || $closed) ? 0 : $order->total;
    $stamp = $order->status === 'cancelled' ? ['Cancelled', '#8a928f']
        : ($order->status === 'returned' ? ['Returned', '#8a928f']
        : ($paid ? ['Paid', '#1f8a5b'] : ($isCod ? ['Cash on delivery', '#c27c0e'] : ['Unpaid', '#b4433f'])));
@endphp

<div class="toolbar">
    <button onclick="window.close()">Close</button>
    <button class="primary" onclick="window.print()">Print</button>
</div>

<div class="sheet">
    {{-- Header: logo | Invoice, number, amount due --}}
    <table>
        <tr>
            <td style="width:55%"><img class="doc-logo" src="{{ $logo }}" alt="{{ setting('business_name') }}"></td>
            <td class="r">
                <div class="doc-title">Invoice</div>
                <div class="doc-no"># {{ $order->order_no }}</div>
                <div class="doc-due-label">{{ $isCod && ! $paid && ! $closed ? 'Collect on Delivery' : 'Balance Due' }}</div>
                <div class="doc-due">{{ $cur }} {{ $m($due) }}</div>
                <div class="doc-stamp" style="color: {{ $stamp[1] }}; border-color: {{ $stamp[1] }}">{{ $stamp[0] }}</div>
            </td>
        </tr>
    </table>

    {{-- From | order details --}}
    <table style="margin-top:18px">
        <tr>
            <td style="width:55%">
                <div class="biz-name">{{ setting('business_name') }}</div>
                @if (setting('business_reg_no'))<div>REG : {{ setting('business_reg_no') }}</div>@endif
                @if (setting('business_address'))<div>{!! nl2br(e(setting('business_address'))) !!}</div>@endif
                <div>{{ collect([setting('business_phone'), setting('business_email')])->filter()->implode(' | ') }}</div>
                @if (setting('business_website'))<div>{{ setting('business_website') }}</div>@endif
            </td>
            <td>
                <table class="meta">
                    <tr><td class="k">Order Date :</td><td class="v">{{ $order->created_at->format('d M Y') }}</td></tr>
                    <tr><td class="k">Payment :</td><td class="v">{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? ucfirst((string) $order->payment_method) }}</td></tr>
                    <tr><td class="k">Channel :</td><td class="v">{{ \App\Models\Order::SOURCES[$order->source] ?? ucfirst((string) $order->source) }}</td></tr>
                    @if ($order->courier)<tr><td class="k">Courier :</td><td class="v">{{ $order->courier }}</td></tr>@endif
                    @if ($order->tracking_no)<tr><td class="k">Tracking No :</td><td class="v">{{ $order->tracking_no }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    {{-- Ship to --}}
    <div style="margin-top:16px">
        <div class="billto-label">Ship To</div>
        <div class="billto-name">{{ $order->customer_name }}</div>
        @if ($order->shipping_address || $order->city)<div>{!! nl2br(e(collect([$order->shipping_address, $order->city])->filter()->implode(', '))) !!}</div>@endif
        @if ($order->customer_phone || $order->customer_email)<div class="muted">{{ collect([$order->customer_phone, $order->customer_email])->filter()->implode(' | ') }}</div>@endif
    </div>

    {{-- Items --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width:28px">#</th>
                <th>Item &amp; Description</th>
                <th class="r" style="width:60px">Qty</th>
                <th class="r" style="width:100px">Rate</th>
                <th class="r" style="width:110px">Amount</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $n => $i)
            <tr>
                <td class="muted">{{ $n + 1 }}</td>
                <td>
                    <div class="item-name">{{ $i->product_name }}</div>
                    @if ($i->variant_name && $i->variant_name !== 'Standard')<div class="item-sub"><b>Size / shade:</b> {{ $i->variant_name }}</div>@endif
                </td>
                <td class="num">{{ $i->quantity }}</td>
                <td class="num">{{ $m($i->unit_price) }}</td>
                <td class="num">{{ $m($i->line_total) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    {{-- Totals --}}
    <table class="totals">
        <tr><td class="k r">Sub Total</td><td class="num">{{ $m($order->subtotal) }}</td></tr>
        @if ($order->discount > 0)<tr><td class="k r">Discount</td><td class="num minus">(-) {{ $m($order->discount) }}</td></tr>@endif
        <tr><td class="k r">Delivery</td><td class="num">{{ $order->delivery_fee > 0 ? $m($order->delivery_fee) : 'Free' }}</td></tr>
        <tr class="strong"><td class="r">Total</td><td class="num">{{ $cur }} {{ $m($order->total) }}</td></tr>
        @if ($paid)<tr><td class="k r">Payment Received</td><td class="num minus">(-) {{ $m($order->total) }}</td></tr>@endif
        <tr class="due"><td class="r">{{ $isCod && ! $paid && ! $closed ? 'Amount to Collect' : 'Balance Due' }}</td><td class="num">{{ $cur }} {{ $m($due) }}</td></tr>
    </table>

    @if ($isCod && ! $paid && ! $closed)
        <div class="collect">
            <table><tr>
                <td><div class="k">Cash on delivery — please collect</div><div class="v">{{ $cur }} {{ $m($order->total) }}</div></td>
                <td class="r" style="vertical-align: middle">{{ $order->items->sum('quantity') }} item(s)</td>
            </tr></table>
        </div>
    @endif

    @if ($order->customer_note)
        <div class="section-title">Notes</div>
        <div class="muted">{!! nl2br(e($order->customer_note)) !!}</div>
    @endif

    <table class="signs">
        <tr>
            <td><div class="sign-line">Packed by</div></td>
            <td class="r"><div class="sign-line">Received by (customer)</div></td>
        </tr>
    </table>

    <div class="thanks">Thank you for shopping with {{ setting('business_name') }}.</div>
</div>
</body></html>
