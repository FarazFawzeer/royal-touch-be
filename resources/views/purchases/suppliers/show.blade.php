@extends('layouts.vertical', ['subtitle' => $supplier->name])

@section('content')
    @include('partials.page-header', [
        'title' => $supplier->name,
        'subtitle' => collect([$supplier->contact_person, $supplier->phone, $supplier->email])->filter()->implode(' · '),
        'actions' => '<a href="'.route('admin.purchases.create', ['supplier' => $supplier->id]).'" class="btn btn-primary">New purchase</a><a href="'.route('admin.suppliers.edit', $supplier).'" class="btn btn-light">Edit</a>',
    ])

    <div class="row g-3 mb-1">
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total bought</p><h4 class="mb-0">{{ money($supplier->purchases()->sum('total')) }}</h4></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">Total paid</p><h4 class="mb-0">{{ money($supplier->purchases()->sum('paid_amount')) }}</h4></div></div></div>
        <div class="col-md-4"><div class="card h-100"><div class="card-body"><p class="text-muted mb-1">We still owe</p><h4 class="mb-0 {{ $supplier->balance_due > 0 ? 'text-danger' : 'text-success' }}">{{ money($supplier->balance_due) }}</h4></div></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Purchases</h5></div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Their invoice</th><th class="num">Total</th><th class="num">Balance</th></tr></thead>
                        <tbody>
                            @forelse ($purchases as $p)
                                <tr onclick="location='{{ route('admin.purchases.show', $p) }}'" style="cursor:pointer">
                                    <td class="fw-medium">{{ $p->reference }}</td><td>{{ $p->purchase_date->format('d M Y') }}</td><td>{{ $p->supplier_invoice_no }}</td>
                                    <td class="num">{{ money($p->total) }}</td>
                                    <td class="num {{ $p->balance > 0 ? 'text-danger' : 'text-success' }}">{{ money($p->balance) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No purchases yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">{{ $purchases->links() }}</div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Payments made</h5></div>
                <ul class="list-group list-group-flush">
                    @forelse ($payments as $pay)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $pay->payment_date->format('d M Y') }}<br><small class="text-muted">{{ ucwords(str_replace('_', ' ', $pay->method)) }} {{ $pay->reference }}</small></span>
                            <b>{{ money($pay->amount) }}</b>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No payments yet.</li>
                    @endforelse
                </ul>
            </div>
            @if ($supplier->address || $supplier->notes)
                <div class="card"><div class="card-body small">
                    @if ($supplier->address)<p class="mb-2"><b>Address</b><br>{!! nl2br(e($supplier->address)) !!}</p>@endif
                    @if ($supplier->notes)<p class="mb-0"><b>Notes</b><br>{!! nl2br(e($supplier->notes)) !!}</p>@endif
                </div></div>
            @endif
        </div>
    </div>
@endsection
