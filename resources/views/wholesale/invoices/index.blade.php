@extends('layouts.vertical', ['subtitle' => 'Wholesale invoices'])

@section('content')
    @include('partials.page-header', ['title' => 'Wholesale invoices', 'subtitle' => 'Outstanding: '.money($outstanding),
        'actions' => '<a href="'.route('admin.invoices.create').'" class="btn btn-primary">New invoice</a>'])

    <ul class="nav nav-pills mb-3">
        @foreach (['' => 'All', 'unpaid' => 'Unpaid', 'partial' => 'Part paid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'] as $k => $l)
            <li class="nav-item"><a class="nav-link {{ request('status', '') === $k ? 'active' : '' }}" href="{{ route('admin.invoices.index', array_filter(['status' => $k])) }}">{{ $l }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <div class="col-md-3"><input name="q" class="form-control" placeholder="Invoice no" value="{{ request('q') }}"></div>
                <div class="col-md-3"><select name="customer" class="form-select"><option value="">All customers</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer') == $c->id)>{{ $c->business_name ?: $c->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Due</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr onclick="location='{{ route('admin.invoices.show', $inv) }}'" style="cursor:pointer">
                            <td class="fw-medium">{{ $inv->invoice_no }}</td>
                            <td>{{ $inv->customer->business_name ?: $inv->customer->name }}</td>
                            <td>{{ $inv->invoice_date->format('d M Y') }}</td>
                            <td class="{{ $inv->is_overdue ? 'text-danger fw-medium' : '' }}">{{ $inv->due_date?->format('d M Y') ?? '—' }}</td>
                            <td class="num">{{ money($inv->total) }}</td>
                            <td class="num">{{ money($inv->paid_amount) }}</td>
                            <td class="num">{{ money($inv->balance) }}</td>
                            <td>@include('partials.pay-badge', ['status' => $inv->status]) @if ($inv->is_overdue)<span class="badge bg-danger">Overdue</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $invoices->links() }}</div>
    </div>
@endsection
