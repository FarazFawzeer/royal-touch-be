@extends('layouts.vertical', ['subtitle' => 'Customers'])

@section('content')
    @include('partials.page-header', ['title' => 'Customers', 'subtitle' => 'Wholesale customers with credit accounts, and retail customers from orders',
        'actions' => '<a href="'.route('admin.customers.create', ['type' => $type === 'retail' ? 'retail' : 'wholesale']).'" class="btn btn-primary">Add customer</a>'])

    <ul class="nav nav-pills mb-3">
        @foreach (['wholesale' => 'Wholesale', 'retail' => 'Retail', 'all' => 'All'] as $k => $l)
            <li class="nav-item"><a class="nav-link {{ $type === $k ? 'active' : '' }}" href="{{ route('admin.customers.index', ['type' => $k]) }}">{{ $l }}</a></li>
        @endforeach
    </ul>

    <div class="card">
        <div class="card-header">
            <form class="d-flex gap-2" style="max-width:460px">
                <input type="hidden" name="type" value="{{ $type }}">
                <input name="q" class="form-control" placeholder="Name, business or phone" value="{{ request('q') }}"><button class="btn btn-light">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Customer</th><th>Phone</th><th>City</th><th>Type</th><th class="num">Orders</th><th class="num">Invoiced</th><th class="num">Balance owed</th></tr></thead>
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
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $customers->links() }}</div>
    </div>
@endsection
