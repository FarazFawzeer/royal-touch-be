<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Receipt {{ $sale->sale_no }} | {{ setting('business_name', config('app.name')) }}</title>
@include('documents.print-head')
<style>
    /* Sized for 80mm thermal printers (72mm printable); also fine on 58mm. Black only. */
    @page { size: 80mm auto; margin: 0; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11.5px; line-height: 1.35; width: 72mm; margin: 0 auto; padding: 5mm 0 6mm; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 1.5px 0; }
    .c { text-align: center; } .r { text-align: right; white-space: nowrap; } .b { font-weight: bold; }
    .small { font-size: 10px; }
    .rule { border-top: 1px dashed #000; margin: 7px 0; }
    .rule-solid { border-top: 1.5px solid #000; margin: 7px 0; }
    .logo { max-width: 46mm; max-height: 20mm; margin-bottom: 4px; filter: grayscale(1); }
    .biz { font-size: 15px; font-weight: bold; letter-spacing: .3px; }
    .title { font-size: 12px; font-weight: bold; letter-spacing: 2px; margin: 2px 0; }
    .meta td:first-child { width: 40%; }
    .items th { font-size: 10px; font-weight: bold; text-align: left; padding: 0 0 4px; border-bottom: 1px solid #000; }
    .items th.r { text-align: right; }
    .items td { padding-top: 5px; }
    .items .name { font-weight: bold; }
    .items .sub { font-size: 10px; }
    .total td { font-size: 15px; font-weight: bold; padding: 3px 0; }
    .void { border: 2px solid #000; padding: 4px; font-size: 16px; font-weight: bold; letter-spacing: 3px; text-align: center; margin: 6px 0; }
    .noprint { margin-top: 12px; }
    .noprint button { font: inherit; padding: 6px 12px; border: 1px solid #999; border-radius: 4px; background: #fff; cursor: pointer; }
    @media print { .noprint { display: none; } }
</style></head>
<body onload="window.print()">
@php
    $m = fn ($v) => number_format((float) $v, 2);
    $payLabel = ['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Bank transfer'][$sale->payment_method] ?? ucfirst((string) $sale->payment_method);
@endphp
    <div class="c">
        @if (setting('logo'))<img class="logo" src="{{ asset(setting('logo')) }}" alt=""><br>@endif
        <div class="biz">{{ setting('business_name') }}</div>
        @if (setting('business_address'))<div class="small">{{ setting('business_address') }}</div>@endif
        @if (setting('business_phone'))<div class="small">Tel: {{ setting('business_phone') }}</div>@endif
        @if (setting('business_reg_no'))<div class="small">REG: {{ setting('business_reg_no') }}</div>@endif
    </div>

    <div class="rule-solid"></div>
    <div class="c title">SALES RECEIPT</div>
    <table class="meta">
        <tr><td>Receipt #</td><td class="r b">{{ $sale->sale_no }}</td></tr>
        <tr><td>Date</td><td class="r">{{ $sale->created_at->format('d M Y, h:i A') }}</td></tr>
        @if ($sale->cashier)<tr><td>Cashier</td><td class="r">{{ $sale->cashier->name }}</td></tr>@endif
    </table>
    @if ($sale->status === 'void')<div class="void">VOID</div>@endif
    <div class="rule"></div>

    <table class="items">
        <thead><tr><th>Item</th><th class="r" style="width:30%">Amount</th></tr></thead>
        <tbody>
        @foreach ($sale->items as $item)
            <tr>
                <td>
                    <div class="name">{{ $item->product_name }}</div>
                    <div class="sub">
                        @if ($item->variant_name && $item->variant_name !== 'Standard'){{ $item->variant_name }} · @endif{{ $item->quantity }} x {{ $m($item->unit_price) }}
                    </div>
                </td>
                <td class="r">{{ $m($item->line_total) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="rule"></div>
    <table>
        <tr><td>Sub Total</td><td class="r">{{ $m($sale->subtotal) }}</td></tr>
        @if ($sale->discount > 0)<tr><td>Discount</td><td class="r">(-) {{ $m($sale->discount) }}</td></tr>@endif
    </table>
    <div class="rule-solid"></div>
    <table class="total"><tr><td>TOTAL</td><td class="r">{{ setting('currency_symbol', 'Rs.') }} {{ $m($sale->total) }}</td></tr></table>
    <div class="rule-solid"></div>
    <table>
        <tr><td>Paid ({{ $payLabel }})</td><td class="r">{{ $m($sale->amount_tendered) }}</td></tr>
        @if ($sale->change_due > 0)<tr class="b"><td>Change</td><td class="r">{{ $m($sale->change_due) }}</td></tr>@endif
    </table>

    <div class="rule"></div>
    <div class="c small">{{ $sale->items->count() }} line(s) · {{ $sale->items->sum('quantity') }} item(s)</div>
    @if (setting('receipt_footer'))<div class="c" style="margin-top:6px">{{ setting('receipt_footer') }}</div>@endif
    @if (setting('business_website'))<div class="c small" style="margin-top:2px">{{ setting('business_website') }}</div>@endif

    <div class="c noprint"><button onclick="window.print()">Print again</button> <button onclick="window.close()">Close</button></div>
</body></html>
