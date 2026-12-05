@extends('layouts.vertical', ['subtitle' => 'Wholesale invoices'])

@section('content')
    @include('partials.page-header', ['title' => 'Wholesale invoices', 'subtitle' => 'Outstanding: '.money($outstanding),
        'actions' => '<a href="'.route('admin.invoices.create').'" class="btn btn-primary">New invoice</a>'])


    <div class="card">
        <nav class="rt-filter-tabs">
            @foreach (['' => 'All', 'unpaid' => 'Unpaid', 'partial' => 'Part paid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'] as $k => $l)
                <a class="{{ request('status', '') === $k ? 'active' : '' }}" href="{{ route('admin.invoices.index', array_filter(['status' => $k])) }}">{{ $l }}</a>
            @endforeach
        </nav>
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <input type="hidden" name="status" value="{{ request('status') }}">
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Invoice no" value="{{ request('q') }}" autocomplete="off"></label>
                <div class="rt-filter-fields">
                    <select name="customer" class="form-select"><option value="">All customers</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer') == $c->id)>{{ $c->business_name ?: $c->name }}</option>@endforeach</select>
                    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Invoice</th><th>Customer</th><th>Date</th><th>Due</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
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
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'view', 'href' => route('admin.invoices.show', $inv)])
                                @include('partials.act', ['do' => 'pdf', 'href' => route('admin.invoices.pdf', $inv)])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No invoices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $invoices->links() }}</div>
    </div>
@endsection
