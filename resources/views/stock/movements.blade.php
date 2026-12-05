@extends('layouts.vertical', ['subtitle' => 'Stock history'])

@section('content')
    @include('partials.page-header', ['title' => 'Stock history', 'subtitle' => 'Every change to stock, newest first'])

    <div class="card">
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>

                <div class="rt-filter-fields">
                    <select name="type" class="form-select"><option value="">All types</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
                    <div class="rt-daterange"><input type="date" name="from" class="form-control" value="{{ request('from') }}" title="From"><span>to</span><input type="date" name="to" class="form-control" value="{{ request('to') }}" title="To"></div>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>When</th><th>Product</th><th>Type</th><th class="num">Qty</th><th class="num">Cost each</th><th>Batch expiry</th><th>Note</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td class="text-nowrap"><small>{{ $m->created_at->format('d M Y H:i') }}</small></td>
                            <td>{{ $m->variant?->full_name }}</td>
                            <td><small>{{ $m->type_label }}</small></td>
                            <td class="num fw-medium {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                            <td class="num"><small>{{ money($m->unit_cost) }}</small></td>
                            <td><small>{{ $m->batch?->expiry_date?->format('d M Y') }}</small></td>
                            <td><small>{{ $m->note }}</small></td>
                            <td><small>{{ $m->user?->name ?? 'Website' }}</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No stock changes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $movements->links() }}</div>
    </div>
@endsection
