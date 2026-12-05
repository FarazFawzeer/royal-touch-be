@extends('layouts.vertical', ['subtitle' => $purchase->reference])

@section('content')
    @include('partials.page-header', [
        'title' => 'Purchase '.$purchase->reference,
        'subtitle' => $purchase->purchase_date->format('d M Y').' · '.$purchase->supplier->name,
        'actions' => '<button onclick="window.print()" class="btn btn-light no-print">Print</button>',
    ])

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th class="num">Cost each</th><th class="num">Total</th><th class="num">Left</th></tr></thead>
                        <tbody>
                            @foreach ($purchase->items as $item)
                                <tr>
                                    <td>{{ $item->variant?->full_name }}<br><small class="text-muted">{{ $item->variant?->sku }}</small></td>
                                    <td>{{ $item->batch_no ?: '—' }}</td>
                                    <td>{{ $item->expiry_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="num">{{ $item->quantity }}</td>
                                    <td class="num">{{ money($item->unit_cost) }}</td>
                                    <td class="num">{{ money($item->line_total) }}</td>
                                    <td class="num text-muted">{{ $item->batch?->qty_remaining ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="5" class="text-end">Subtotal</td><td class="num">{{ money($purchase->subtotal) }}</td><td></td></tr>
                            @if ($purchase->discount > 0)<tr><td colspan="5" class="text-end">Discount</td><td class="num">− {{ money($purchase->discount) }}</td><td></td></tr>@endif
                            @if ($purchase->shipping > 0)<tr><td colspan="5" class="text-end">Shipping</td><td class="num">{{ money($purchase->shipping) }}</td><td></td></tr>@endif
                            <tr class="fw-bold"><td colspan="5" class="text-end">Total</td><td class="num">{{ money($purchase->total) }}</td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @if ($purchase->notes)<div class="card"><div class="card-body"><b>Notes</b><br>{!! nl2br(e($purchase->notes)) !!}</div></div>@endif
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1"><span>Total</span><b>{{ money($purchase->total) }}</b></div>
                    <div class="d-flex justify-content-between mb-1"><span>Paid</span><span>{{ money($purchase->paid_amount) }}</span></div>
                    <div class="d-flex justify-content-between fs-5"><span>Balance</span><b class="{{ $purchase->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money($purchase->balance) }}</b></div>
                    <div class="mt-2">@include('partials.pay-badge', ['status' => $purchase->payment_status])</div>
                </div>
                @if ($purchase->payments->count())
                    <ul class="list-group list-group-flush">
                        @foreach ($purchase->payments as $pay)
                            <li class="list-group-item d-flex justify-content-between small"><span>{{ $pay->payment_date->format('d M Y') }} · {{ ucwords(str_replace('_', ' ', $pay->method)) }}</span><span>{{ money($pay->amount) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($purchase->balance > 0)
                <div class="card no-print">
                    <div class="card-header"><h5 class="card-title mb-0">Record payment to supplier</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.purchases.payments', $purchase) }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Amount</label><input type="number" step="0.01" min="0.01" max="{{ $purchase->balance }}" name="amount" class="form-control" value="{{ $purchase->balance }}" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="{{ today()->toDateString() }}" required></div>
                                <div class="col-6"><label class="form-label small">Method</label><select name="method" class="form-select"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="cheque">Cheque</option><option value="card">Card</option></select></div>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control" placeholder="Cheque / transfer no."></div>
                            <button class="btn btn-primary w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card no-print"><div class="card-body small text-muted">
                Entered by {{ $purchase->creator?->name ?? '—' }} on {{ $purchase->created_at->format('d M Y H:i') }}
                <form method="POST" action="{{ route('admin.purchases.destroy', $purchase) }}" class="mt-2" data-confirm="Delete this purchase and remove its stock? Only possible if none of it has been sold.">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-soft-danger">Delete purchase</button>
                </form>
            </div></div>
        </div>
    </div>
@endsection
