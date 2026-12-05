@extends('layouts.vertical', ['subtitle' => 'Payments received'])

@section('content')
    @include('partials.page-header', ['title' => 'Payments received', 'subtitle' => 'Money received from wholesale customers'])

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><select name="customer" class="form-select"><option value="">All customers</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer') == $c->id)>{{ $c->business_name ?: $c->name }}</option>@endforeach</select></div>
                <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Customer</th><th>Invoice</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td><a href="{{ route('admin.customers.show', $p->customer) }}">{{ $p->customer->business_name ?: $p->customer->name }}</a></td>
                            <td>@if ($p->invoice)<a href="{{ route('admin.invoices.show', $p->invoice) }}">{{ $p->invoice->invoice_no }}</a>@else <span class="text-muted">On account</span>@endif</td>
                            <td>{{ \App\Models\CustomerPayment::METHODS[$p->method] ?? $p->method }}</td>
                            <td>{{ $p->reference }}</td>
                            <td class="num fw-medium">{{ money($p->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $payments->links() }}</div>
    </div>
@endsection
