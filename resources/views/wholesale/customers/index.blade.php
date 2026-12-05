@extends('layouts.vertical', ['subtitle' => 'Customers'])

@section('content')
    @include('partials.page-header', ['title' => 'Customers', 'subtitle' => 'Wholesale customers with credit accounts, and retail customers from orders',
        'actions' => '<a href="'.route('admin.customers.create', ['type' => $type === 'retail' ? 'retail' : 'wholesale']).'" class="btn btn-primary">Add customer</a>'])


    <div class="card">
        <nav class="rt-filter-tabs">
            @foreach (['wholesale' => 'Wholesale', 'retail' => 'Retail', 'all' => 'All'] as $k => $l)
                <a class="{{ $type === $k ? 'active' : '' }}" href="{{ route('admin.customers.index', ['type' => $k]) }}">{{ $l }}</a>
            @endforeach
        </nav>
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <input type="hidden" name="type" value="{{ $type }}">
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Name, business or phone" value="{{ request('q') }}" autocomplete="off"></label>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Customer</th><th>Phone</th><th>City</th><th>Type</th><th class="num">Orders</th><th class="num">Invoiced</th><th class="num">Balance owed</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($customers as $c)
                        @php($bal = (float) $c->opening_balance + (float) $c->invoiced - (float) $c->paid)
                        <tr onclick="location='{{ route('admin.customers.show', $c) }}'" style="cursor:pointer">
                            <td><span class="fw-medium">{{ $c->business_name ?: $c->name }}</span>@if ($c->business_name)<br><small class="text-muted">{{ $c->name }}</small>@endif
                                @unless ($c->is_active)<span class="badge bg-secondary">Inactive</span>@endunless</td>
                            <td>{{ $c->phone }}</td>
                            <td>{{ $c->city }}</td>
                            <td><span class="badge {{ $c->type === 'wholesale' ? 'bg-primary-subtle text-primary' : 'bg-light text-dark' }}">{{ ucfirst($c->type) }}</span></td>
                            <td class="num">{{ $c->orders_count }}</td>
                            <td class="num">{{ money($c->invoiced) }}</td>
                            <td class="num {{ $bal > 0 ? 'text-danger fw-medium' : '' }}">{{ money($bal) }}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'view', 'href' => route('admin.customers.show', $c)])
                                @include('partials.act', ['do' => 'edit', 'href' => route('admin.customers.edit', $c)])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $customers->links() }}</div>
    </div>
@endsection
