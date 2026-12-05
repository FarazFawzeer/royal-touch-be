@extends('layouts.vertical', ['subtitle' => 'Stock levels'])

@section('content')
    @include('partials.page-header', ['title' => 'Stock levels', 'actions' => '<a href="'.route('admin.stock.adjust').'" class="btn btn-light">Adjust stock</a>'])

    <div class="row g-3 mb-1">
        @foreach ([
            ['Items in stock', number_format($summary['items']), 'primary', 'solar:box-outline'],
            ['Units', number_format($summary['units']), 'info', 'solar:layers-outline'],
            ['Value at cost', money($summary['cost_value']), 'success', 'solar:wallet-outline'],
            ['Value at retail', money($summary['retail_value']), 'warning', 'solar:tag-price-outline'],
        ] as [$label, $value, $color, $icon])
            <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body rt-stat">
                <span class="rt-stat-icon bg-{{ $color }}-subtle text-{{ $color }}"><iconify-icon icon="{{ $icon }}"></iconify-icon></span>
                <div><p>{{ $label }}</p><h4>{{ $value }}</h4></div>
            </div></div></div>
        @endforeach
    </div>

    <div class="d-flex gap-2 mb-3">
        <a href="{{ route('admin.stock.low') }}" class="btn btn-sm btn-soft-danger">{{ $summary['low'] }} low / out of stock</a>
        <a href="{{ route('admin.stock.expiry') }}" class="btn btn-sm btn-soft-warning">{{ $summary['expiring'] }} batches expiring soon</a>
    </div>

    <div class="card">
        <div class="card-header">
            <form class="row g-2">
                <div class="col-md-4"><input name="q" class="form-control" placeholder="Product, SKU or barcode" value="{{ request('q') }}"></div>
                <div class="col-md-2"><select name="brand" class="form-select"><option value="">All brands</option>@foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><select name="category" class="form-select"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><select name="filter" class="form-select">
                    <option value="">All items</option>
                    <option value="in" @selected(request('filter') === 'in')>In stock</option>
                    <option value="low" @selected(request('filter') === 'low')>Low stock</option>
                    <option value="out" @selected(request('filter') === 'out')>Out of stock</option>
                </select></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>SKU / Barcode</th><th>Brand</th><th class="num">Retail</th><th class="num">Cost</th><th class="num">In stock</th><th class="num">Alert at</th><th></th></tr></thead>
                <tbody>
                    @forelse ($variants as $v)
                        <tr>
                            <td><a href="{{ route('admin.products.show', $v->product_id) }}" class="fw-medium">{{ $v->full_name }}</a></td>
                            <td>{{ $v->sku }}<br><small class="text-muted">{{ $v->barcode }}</small></td>
                            <td>{{ $v->product->brand?->name }}</td>
                            <td class="num">{{ money($v->retail_price) }}</td>
                            <td class="num">{{ money($v->cost_price) }}</td>
                            <td class="num"><span class="badge fs-12 {{ $v->stock_qty <= 0 ? 'bg-danger' : ($v->is_low_stock ? 'bg-warning' : 'bg-success') }}">{{ $v->stock_qty }}</span></td>
                            <td class="num text-muted">{{ $v->low_stock_threshold }}</td>
                            <td class="text-end"><a href="{{ route('admin.stock.adjust', ['variant' => $v->id]) }}" class="btn btn-sm btn-light">Adjust</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $variants->links() }}</div>
    </div>
@endsection
