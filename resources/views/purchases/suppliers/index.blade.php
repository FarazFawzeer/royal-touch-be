@extends('layouts.vertical', ['subtitle' => 'Suppliers'])

@section('content')
    @include('partials.page-header', ['title' => 'Suppliers', 'actions' => '<a href="'.route('admin.suppliers.create').'" class="btn btn-primary">Add supplier</a>'])

    <div class="card">
        <div class="card-header">
            <form class="d-flex gap-2" style="max-width:420px"><input name="q" class="form-control" placeholder="Search name or phone" value="{{ request('q') }}"><button class="btn btn-light">Search</button></form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Supplier</th><th>Contact</th><th class="num">Purchases</th><th class="num">Total bought</th><th class="num">We owe</th></tr></thead>
                <tbody>
                    @forelse ($suppliers as $s)
                        @php($due = (float) $s->total_purchased - (float) $s->total_paid)
                        <tr onclick="location='{{ route('admin.suppliers.show', $s) }}'" style="cursor:pointer">
                            <td class="fw-medium">{{ $s->name }} @unless ($s->is_active)<span class="badge bg-secondary">Inactive</span>@endunless</td>
                            <td>{{ $s->contact_person }}<br><small class="text-muted">{{ $s->phone }}</small></td>
                            <td class="num">{{ $s->purchases_count }}</td>
                            <td class="num">{{ money($s->total_purchased) }}</td>
                            <td class="num {{ $due > 0 ? 'text-danger fw-medium' : '' }}">{{ money($due) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No suppliers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $suppliers->links() }}</div>
    </div>
@endsection
