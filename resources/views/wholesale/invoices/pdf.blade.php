<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Invoice {{ $invoice->invoice_no }} - {{ setting('business_name', config('app.name')) }}</title>
@include('documents.styles')
</head>
<body>
@php
    $cur = setting('currency_symbol', 'Rs.');
    $m = fn ($v) => number_format((float) $v, 2);
    $logo = setting('logo') && file_exists(public_path(setting('logo'))) ? public_path(setting('logo')) : public_path('images/brand/logo-on-white.png');
    $c = $invoice->customer;
    $days = $invoice->due_date ? $invoice->invoice_date->diffInDays($invoice->due_date) : 0;
    $terms = $days > 0 ? "Net {$days} days" : 'Due on receipt';
    $stamp = ['paid' => ['Paid', '#1f8a5b'], 'partial' => ['Part paid', '#c27c0e'], 'void' => ['Void', '#8a928f']][$invoice->status] ?? null;
    if ($invoice->is_overdue) $stamp = ['Overdue', '#b4433f'];
    $termLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) setting('invoice_terms')))));
@endphp

    {{-- Header: logo | Invoice, number, balance due --}}
    <table>
        <tr>
            <td style="width:55%"><img class="doc-logo" src="{{ $logo }}"></td>
            <td class="r">
                <div class="doc-title">Invoice</div>
                <div class="doc-no"># {{ $invoice->invoice_no }}</div>
                <div class="doc-due-label">Balance Due</div>
                <div class="doc-due">{{ $cur }} {{ $m($invoice->balance) }}</div>
                @if ($stamp)<div class="doc-stamp" style="color: {{ $stamp[1] }}; border-color: {{ $stamp[1] }}">{{ $stamp[0] }}</div>@endif
            </td>
        </tr>
    </table>

    {{-- From | dates --}}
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
                    <tr><td class="k">Invoice Date :</td><td class="v">{{ $invoice->invoice_date->format('d M Y') }}</td></tr>
                    <tr><td class="k">Terms :</td><td class="v">{{ $terms }}</td></tr>
                    <tr><td class="k">Due Date :</td><td class="v">{{ ($invoice->due_date ?? $invoice->invoice_date)->format('d M Y') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Bill to --}}
    <div style="margin-top:16px">
        <div class="billto-label">Bill To</div>
        <div class="billto-name">{{ $c->business_name ?: $c->name }}</div>
        @if ($c->business_name && $c->name)<div>Attn: {{ $c->name }}</div>@endif
        @if ($c->address || $c->city)<div>{{ collect([$c->address, $c->city])->filter()->implode(', ') }}</div>@endif
        @if ($c->phone || $c->email)<div class="muted">{{ collect([$c->phone, $c->email])->filter()->implode(' | ') }}</div>@endif
    </div>

    {{-- Items --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th>Item &amp; Description</th>
                <th class="r" style="width:9%">Qty</th>
                <th class="r" style="width:16%">Rate</th>
                <th class="r" style="width:18%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->product_name }}</div>
                        @if ($item->variant_name && $item->variant_name !== 'Standard')<div class="item-sub"><b>Size / shade:</b> {{ $item->variant_name }}</div>@endif
                    </td>
                    <td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                    <td class="num">{{ $m($item->unit_price) }}</td>
                    <td class="num">{{ $m($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Payments received against this invoice --}}
    @if ($invoice->payments->count())
        <div class="section-title">Payments Received</div>
        <table class="sub">
            <thead><tr><th style="width:5%">#</th><th>Method &amp; Reference</th><th style="width:22%">Date</th><th class="r" style="width:18%">Amount</th></tr></thead>
            <tbody>
                @foreach ($invoice->payments->sortBy('payment_date')->values() as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><span class="b">{{ ucwords(str_replace('_', ' ', $p->method)) }}</span>@if ($p->reference)<div class="item-sub"><b>Ref:</b> {{ $p->reference }}</div>@endif</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($p->payment_date)->format('d M Y') }}</td>
                        <td class="num">{{ $m($p->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Totals --}}
    <table class="totals">
        <tr><td class="k">Sub Total</td><td class="num">{{ $m($invoice->subtotal) }}</td></tr>
        @if ($invoice->discount > 0)<tr><td class="k">Discount</td><td class="num minus">(-) {{ $m($invoice->discount) }}</td></tr>@endif
        <tr class="strong"><td>Total</td><td class="num">{{ $cur }} {{ $m($invoice->total) }}</td></tr>
        @if ($invoice->paid_amount > 0)<tr><td class="k">Payments Made</td><td class="num minus">(-) {{ $m($invoice->paid_amount) }}</td></tr>@endif
        <tr class="due"><td>Balance Due</td><td class="num">{{ $cur }} {{ $m($invoice->balance) }}</td></tr>
    </table>

    @if ($invoice->notes)
        <div class="section-title">Notes</div>
        <div class="muted">{!! nl2br(e($invoice->notes)) !!}</div>
    @endif

    @if (count($termLines))
        <div class="terms">
            <div class="section-title" style="margin-top:0">Terms &amp; Conditions</div>
            <ol>@foreach ($termLines as $t)<li>{{ $t }}</li>@endforeach</ol>
        </div>
    @endif

    {{-- Signatures --}}
    <table class="signs">
        <tr>
            <td>
                <div class="sign-line">
                    <div class="b">{{ setting('signatory_name') ?: setting('business_name') }}</div>
                    <div class="muted">Authorized Signature</div>
                </div>
            </td>
            <td class="r">
                <div class="sign-line" style="margin-left:auto">
                    <div class="b">{{ $c->business_name ?: $c->name }}</div>
                    <div class="muted">Customer Signature</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="thanks">Thank you for your business.</div>
</body></html>
