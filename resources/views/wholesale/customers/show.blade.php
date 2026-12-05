@extends('layouts.vertical', ['subtitle' => $customer->name])

@php($balance = $customer->balance)

@section('content')
    @include('partials.page-header', [
        'title' => $customer->business_name ?: $customer->name,
        'subtitle' => collect([$customer->business_name ? $customer->name : null, $customer->phone, $customer->city])->filter()->implode(' · '),
        'actions' => ($customer->type === 'wholesale' ? '<a href="'.route('admin.invoices.create', ['customer' => $customer->id]).'" class="btn btn-primary">New invoice</a>' : '')
            .'<a href="'.route('admin.customers.edit', $customer).'" class="btn btn-light">Edit</a>',
    ])

    <div class="row g-3 mb-1">
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Balance owed</p><h4 class="mb-0 {{ $balance > 0 ? 'text-danger' : 'text-success' }}">{{ money($balance) }}</h4>
            @if ($balance < 0)<small class="text-success">Credit in their favour</small>@endif</div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Credit limit</p><h4 class="mb-0">{{ $customer->credit_limit > 0 ? money($customer->credit_limit) : 'No limit' }}</h4>
            @if ($customer->credit_limit > 0 && $balance > $customer->credit_limit)<small class="text-danger fw-bold">Over limit</small>@endif</div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total invoiced</p><h4 class="mb-0">{{ money($customer->invoices()->where('status', '!=', 'void')->sum('total')) }}</h4></div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total paid</p><h4 class="mb-0">{{ money($customer->payments()->sum('amount')) }}</h4></div></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            @if ($customer->type === 'wholesale' || $invoices->total())
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Invoices</h5></div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead class="table-light"><tr><th>Invoice</th><th>Date</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($invoices as $inv)
                                    <tr onclick="location='{{ route('admin.invoices.show', $inv) }}'" style="cursor:pointer">
                                        <td class="fw-medium">{{ $inv->invoice_no }}</td>
                                        <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                                        <td class="{{ $inv->is_overdue ? 'text-danger fw-medium' : '' }}">{{ $inv->due_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="num">{{ money($inv->total) }}</td>
                                        <td class="num">{{ money($inv->balance) }}</td>
                                        <td>@include('partials.pay-badge', ['status' => $inv->status])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No invoices yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">{{ $invoices->links() }}</div>
                </div>
            @endif

            @if ($orders->count())
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Online orders</h5></div>
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <tbody>
                                @foreach ($orders as $o)
                                    <tr onclick="location='{{ route('admin.orders.show', $o) }}'" style="cursor:pointer">
                                        <td class="fw-medium">{{ $o->order_no }}</td><td>{{ $o->created_at->format('d M Y') }}</td><td>{{ $o->source_label }}</td>
                                        <td class="num">{{ money($o->total) }}</td>
                                        <td><span class="badge bg-{{ $o->status_color }}-subtle text-{{ $o->status_color }}">{{ $o->status_label }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            @if ($customer->type === 'wholesale')
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Receive payment</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.customers.payments', $customer) }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ $balance > 0 ? $balance : '' }}" required></div>
                            <div class="row g-2 mb-2">
                                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="{{ today()->toDateString() }}" required></div>
                                <div class="col-6"><label class="form-label small">Method</label>
                                    <select name="method" class="form-select">@foreach (\App\Models\CustomerPayment::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                            </div>
                            <div class="mb-2"><label class="form-label small">Apply to</label>
                                <select name="invoice_id" class="form-select">
                                    <option value="">Oldest unpaid invoices first</option>
                                    @foreach ($openInvoices as $inv)<option value="{{ $inv->id }}">{{ $inv->invoice_no }} — {{ money($inv->balance) }} due</option>@endforeach
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small">Reference</label><input name="reference" class="form-control" placeholder="Cheque / transfer no."></div>
                            <button class="btn btn-success w-100">Save payment</button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payments received</h5></div>
                <ul class="list-group list-group-flush">
                    @forelse ($payments as $pay)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>{{ $pay->payment_date->format('d M Y') }} · {{ \App\Models\CustomerPayment::METHODS[$pay->method] ?? $pay->method }}
                                <br><small class="text-muted">{{ $pay->invoice?->invoice_no ?? 'On account' }} {{ $pay->reference }}</small></span>
                            <span class="text-end"><b>{{ money($pay->amount) }}</b>
                                <form method="POST" action="{{ route('admin.payments.destroy', $pay) }}" data-confirm="Delete this payment?">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">delete</button></form>
                            </span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No payments yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card"><div class="card-body small">
                @if ($customer->email)<p class="mb-1">{{ $customer->email }}</p>@endif
                @if ($customer->address)<p class="mb-1">{!! nl2br(e($customer->address)) !!}</p>@endif
                @if ($customer->opening_balance != 0)<p class="mb-1">Opening balance: {{ money($customer->opening_balance) }}</p>@endif
                @if ($customer->notes)<p class="mb-0 text-muted">{!! nl2br(e($customer->notes)) !!}</p>@endif
            </div></div>
        </div>
    </div>
@endsection
