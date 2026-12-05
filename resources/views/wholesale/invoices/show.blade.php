@extends('layouts.vertical', ['subtitle' => $invoice->invoice_no])

@section('content')
    @include('partials.page-header', [
        'title' => 'Invoice '.$invoice->invoice_no,
        'subtitle' => ($invoice->customer->business_name ?: $invoice->customer->name).' · '.$invoice->invoice_date->format('d M Y'),
        'actions' => '<a href="'.route('admin.invoices.pdf', $invoice).'" target="_blank" class="btn btn-primary">PDF / Print</a>'
            .'<a href="'.route('admin.customers.show', $invoice->customer).'" class="btn btn-light">Customer account</a>',
    ])

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th>
                            @if (auth()->user()->canAccess('reports'))<th class="num text-muted">Profit</th>@endif</tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->product_name }} @if ($item->variant_name && $item->variant_name !== 'Standard')<span class="text-muted">— {{ $item->variant_name }}</span>@endif</td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ money($item->unit_price) }}</td>
                                    <td class="num">{{ money($item->line_total) }}</td>
                                    @if (auth()->user()->canAccess('reports'))<td class="num text-muted">{{ money($item->line_total - $item->quantity * $item->unit_cost) }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end">Subtotal</td><td class="num">{{ money($invoice->subtotal) }}</td></tr>
                            @if ($invoice->discount > 0)<tr><td colspan="3" class="text-end">Discount</td><td class="num">− {{ money($invoice->discount) }}</td></tr>@endif
                            <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="num">{{ money($invoice->total) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @if ($invoice->notes)<div class="card"><div class="card-body"><b>Notes</b><br>{!! nl2br(e($invoice->notes)) !!}</div></div>@endif
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-2">@include('partials.pay-badge', ['status' => $invoice->status]) @if ($invoice->is_overdue)<span class="badge bg-danger">Overdue</span>@endif</div>
                    <div class="d-flex justify-content-between mb-1"><span>Total</span><b>{{ money($invoice->total) }}</b></div>
                    <div class="d-flex justify-content-between mb-1"><span>Paid</span><span>{{ money($invoice->paid_amount) }}</span></div>
                    <div class="d-flex justify-content-between fs-5"><span>Balance</span><b class="{{ $invoice->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money($invoice->balance) }}</b></div>
                    <div class="small text-muted mt-2">Due {{ $invoice->due_date?->format('d M Y') ?? '—' }}</div>
                </div>
                @if ($invoice->payments->count())
                    <ul class="list-group list-group-flush">
                        @foreach ($invoice->payments as $pay)
                            <li class="list-group-item d-flex justify-content-between small"><span>{{ $pay->payment_date->format('d M Y') }} · {{ \App\Models\CustomerPayment::METHODS[$pay->method] ?? $pay->method }}</span><span>{{ money($pay->amount) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($invoice->balance > 0)
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Receive payment</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.customers.payments', $invoice->customer) }}">
                            @csrf
                            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                            <div class="mb-2"><label class="form-label small">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $invoice->balance }}" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="{{ today()->toDateString() }}" required></div>
                                <div class="col-6"><label class="form-label small">Method</label><select name="method" class="form-select">@foreach (\App\Models\CustomerPayment::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control"></div>
                            <button class="btn btn-success w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card"><div class="card-body small text-muted">
                Created by {{ $invoice->creator?->name ?? '—' }} on {{ $invoice->created_at->format('d M Y H:i') }}
                @if ($invoice->status !== 'void')
                    <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" class="mt-2" data-confirm="Void this invoice? Its items go back into stock.">
                        @csrf <button class="btn btn-sm btn-soft-danger">Void invoice</button>
                    </form>
                @endif
            </div></div>
        </div>
    </div>
@endsection
