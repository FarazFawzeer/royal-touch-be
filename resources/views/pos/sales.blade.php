@extends('layouts.vertical', ['subtitle' => 'Shop sales'])

@section('content')
    @include('partials.page-header', ['title' => 'Shop sales history', 'actions' => '<a href="'.route('admin.pos.index').'" class="btn btn-primary">New sale</a>'])

    <div class="card">
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Receipt no" value="{{ request('q') }}" autocomplete="off"></label>
                <div class="rt-filter-fields">
                    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Cashier</th><th class="num">Items</th><th>Payment</th><th class="num">Total</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($sales as $s)
                        <tr class="{{ $s->status === 'void' ? 'text-decoration-line-through text-muted' : '' }}">
                            <td class="fw-medium">{{ $s->sale_no }} @if ($s->status === 'void')<span class="badge bg-secondary">Void</span>@endif</td>
                            <td>{{ $s->created_at->format('d M Y h:i A') }}</td>
                            <td>{{ $s->cashier?->name }}</td>
                            <td class="num">{{ $s->items_count }}</td>
                            <td>{{ ['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Transfer'][$s->payment_method] ?? $s->payment_method }}</td>
                            <td class="num">{{ money($s->total) }}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'print', 'title' => 'Print receipt', 'href' => route('admin.pos.receipt', $s), 'blank' => true])
                                @if ($s->status !== 'void' && auth()->user()->canAccess('reports'))
                                    @include('partials.act', ['do' => 'void', 'title' => 'Void receipt', 'action' => route('admin.pos.void', $s), 'confirm' => "Void receipt {$s->sale_no}? Items go back into stock."])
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
