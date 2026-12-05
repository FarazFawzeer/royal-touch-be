@extends('layouts.vertical', ['subtitle' => 'Purchases'])

@section('content')
    @include('partials.page-header', ['title' => 'Purchases', 'subtitle' => 'Stock bought from suppliers', 'actions' => '<a href="'.route('admin.purchases.create').'" class="btn btn-primary">New purchase</a>'])

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-3"><input name="q" class="form-control" placeholder="PO number or supplier invoice" value="{{ request('q') }}"></div>
                <div class="col-md-3"><select name="supplier" class="form-select"><option value="">All suppliers</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                <div class="col-md-2 d-flex gap-2">
                    <select name="payment" class="form-select"><option value="">All</option><option value="due" @selected(request('payment') === 'due')>Unpaid</option></select>
                    <button class="btn btn-primary">Go</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Supplier</th><th class="num">Items</th><th class="num">Total</th><th class="num">Paid</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($purchases as $p)
                        <tr onclick="location='{{ route('admin.purchases.show', $p) }}'" style="cursor:pointer">
                            <td class="fw-medium">{{ $p->reference }}</td>
                            <td>{{ $p->purchase_date->format('d M Y') }}</td>
                            <td>{{ $p->supplier->name }}<br><small class="text-muted">{{ $p->supplier_invoice_no }}</small></td>
                            <td class="num">{{ $p->items_count }}</td>
                            <td class="num">{{ money($p->total) }}</td>
                            <td class="num">{{ money($p->paid_amount) }}</td>
                            <td>@include('partials.pay-badge', ['status' => $p->payment_status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No purchases yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $purchases->links() }}</div>
    </div>
@endsection
