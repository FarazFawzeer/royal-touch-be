@extends('layouts.vertical', ['subtitle' => 'Shop sales'])

@section('content')
    @include('partials.page-header', ['title' => 'Shop sales history', 'actions' => '<a href="'.route('admin.pos.index').'" class="btn btn-primary">New sale</a>'])

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Receipt no" value="{{ request('q') }}"></div>
                <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
                <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th class="num">Items</th><th>Payment</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                    @forelse ($sales as $s)
                        <tr class="{{ $s->status === 'void' ? 'text-decoration-line-through text-muted' : '' }}">
                            <td class="fw-medium">{{ $s->sale_no }} @if ($s->status === 'void')<span class="badge bg-secondary">Void</span>@endif</td>
                            <td>{{ $s->created_at->format('d M Y h:i A') }}</td>
                            <td>{{ $s->cashier?->name }}</td>
                            <td class="num">{{ $s->items_count }}</td>
                            <td>{{ ['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Transfer'][$s->payment_method] ?? $s->payment_method }}</td>
                            <td class="num">{{ money($s->total) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.pos.receipt', $s) }}" target="_blank" class="btn btn-sm btn-light">Receipt</a>
                                @if ($s->status !== 'void' && auth()->user()->canAccess('reports'))
                                    <form method="POST" action="{{ route('admin.pos.void', $s) }}" class="d-inline" data-confirm="Void receipt {{ $s->sale_no }}? Items go back into stock.">
                                        @csrf <button class="btn btn-sm btn-soft-danger">Void</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No sales found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $sales->links() }}</div>
    </div>
@endsection
