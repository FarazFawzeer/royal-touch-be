@extends('layouts.vertical', ['subtitle' => 'Purchases'])

@section('content')
    @include('partials.page-header', ['title' => 'Purchases', 'subtitle' => 'Stock bought from suppliers', 'actions' => '<a href="'.route('admin.purchases.create').'" class="btn btn-primary">New purchase</a>'])

    <div class="card">
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="PO number or supplier invoice" value="{{ request('q') }}" autocomplete="off"></label>
                <div class="rt-filter-fields">
                    <select name="supplier" class="form-select"><option value="">All suppliers</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier') == $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <select name="payment" class="form-select"><option value="">Any payment</option><option value="due" @selected(request('payment') === 'due')>Unpaid</option></select>
                    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Ref</th><th>Date</th><th>Supplier</th><th class="num">Items</th><th class="num">Total</th><th class="num">Paid</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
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
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'view', 'href' => route('admin.purchases.show', $p)])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No purchases yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $purchases->links() }}</div>
    </div>
@endsection
