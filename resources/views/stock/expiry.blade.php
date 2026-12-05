@extends('layouts.vertical', ['subtitle' => 'Expiring stock'])

@section('content')
    @include('partials.page-header', ['title' => 'Expiring stock', 'subtitle' => "Batches in stock that expire within {$days} days (or have already expired)"])

    <div class="card">
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>

                <div class="rt-filter-fields">
                    <label class="rt-filter-label" for="f-days">Expiring within</label><select id="f-days" name="days" class="form-select">@foreach ([30, 60, 90, 180, 365] as $d)<option value="{{ $d }}" @selected($days == $d)>{{ $d }} days</option>@endforeach</select>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>Batch</th><th>Expiry</th><th>Time left</th><th class="num">Qty</th><th class="num">Value at cost</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($batches as $b)
                        @php($left = (int) today()->diffInDays($b->expiry_date, false))
                        <tr class="{{ $left < 0 ? 'table-danger' : '' }}">
                            <td><a href="{{ route('admin.products.show', $b->variant->product_id) }}" class="fw-medium">{{ $b->variant->full_name }}</a></td>
                            <td>{{ $b->batch_no ?: '—' }}</td>
                            <td>{{ $b->expiry_date->format('d M Y') }}</td>
                            <td>{!! $left < 0 ? '<span class="badge bg-danger">Expired</span>' : '<span class="badge '.($left <= 30 ? 'bg-warning' : 'bg-info').'">'.$left.' days</span>' !!}</td>
                            <td class="num">{{ $b->qty_remaining }}</td>
                            <td class="num">{{ money($b->qty_remaining * $b->unit_cost) }}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">@include('partials.act', ['do' => 'writeoff', 'href' => route('admin.stock.adjust', ['variant' => $b->product_variant_id])])</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Nothing expiring in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $batches->links() }}</div>
    </div>
@endsection
