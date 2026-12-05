<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $order->order_no }} — packing slip</title>
<style>
    body { font-family: Arial, sans-serif; font-size: 13px; color: #111; margin: 0; padding: 16px; }
    .slip { max-width: 720px; margin: auto; border: 1px dashed #999; padding: 16px; }
    h2 { margin: 0 0 4px; } .muted { color: #666; } table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { padding: 6px; border-bottom: 1px solid #ddd; text-align: left; } .r { text-align: right; }
    .to { border: 2px solid #111; padding: 10px; margin-top: 12px; font-size: 15px; }
    .row { display: flex; justify-content: space-between; gap: 16px; }
    .cod { font-size: 20px; font-weight: bold; border: 2px solid #111; padding: 6px 10px; display: inline-block; margin-top: 10px; }
    @media print { .noprint { display: none; } body { padding: 0; } .slip { border: none; } }
</style></head>
<body onload="window.print()">
<div class="slip">
    <div class="row">
        <div><h2>{{ setting('business_name') }}</h2><div class="muted">{{ setting('business_phone') }} {{ setting('business_address') }}</div></div>
        <div class="r"><b>{{ $order->order_no }}</b><br>{{ $order->created_at->format('d M Y') }}</div>
    </div>
    <div class="to">
        <b>TO:</b> {{ $order->customer_name }} — {{ $order->customer_phone }}<br>
        {!! nl2br(e($order->shipping_address)) !!}{{ $order->city ? ', '.$order->city : '' }}
    </div>
    <table>
        <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr></thead>
        <tbody>
        @foreach ($order->items as $i)
            <tr><td>{{ $i->product_name }}{{ $i->variant_name && $i->variant_name !== 'Standard' ? ' — '.$i->variant_name : '' }}</td><td class="r">{{ $i->quantity }}</td><td class="r">{{ number_format($i->unit_price, 2) }}</td><td class="r">{{ number_format($i->line_total, 2) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot>
            @if ($order->discount > 0)<tr><td colspan="3" class="r">Discount</td><td class="r">-{{ number_format($order->discount, 2) }}</td></tr>@endif
            <tr><td colspan="3" class="r">Delivery</td><td class="r">{{ number_format($order->delivery_fee, 2) }}</td></tr>
            <tr><th colspan="3" class="r">Total</th><th class="r">{{ money($order->total) }}</th></tr>
        </tfoot>
    </table>
    @if ($order->payment_method === 'cod' && $order->payment_status === 'unpaid')
        <div class="cod">COLLECT CASH: {{ money($order->total) }}</div>
    @else
        <div class="cod">PAID</div>
    @endif
    <p class="noprint"><button onclick="window.print()">Print</button></p>
</div>
</body></html>
