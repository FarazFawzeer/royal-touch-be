@extends('layouts.vertical', ['subtitle' => 'Products'])

@section('content')
    @include('partials.page-header', [
        'title' => 'Products',
        'subtitle' => $products->total().' products',
        'actions' => '<a href="'.route('admin.products.create').'" class="btn btn-primary"><iconify-icon icon="solar:add-circle-outline" class="align-middle"></iconify-icon> Add product</a>',
    ])

    <div class="card">
        <div class="card-header">
            <form class="rt-filterbar" data-auto-filter>
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Name, SKU or scan barcode" value="{{ request('q') }}" autocomplete="off"></label>
                <div class="rt-filter-fields">
                    <select name="brand" class="form-select"><option value="">All brands</option>@foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach</select>
                    <select name="category" class="form-select"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="status" class="form-select"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option><option value="hidden" @selected(request('status') === 'hidden')>Hidden from website</option></select>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light">
                    <tr><th>Product</th><th>Brand / Category</th><th>Sizes / shades</th><th class="num">Retail price</th><th class="num">Stock</th><th>Website</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($products as $p)
                        @php($stock = $p->variants->sum('stock_qty'))
                        @php($prices = $p->variants->pluck('retail_price'))
                        <tr>
                            <td>
                                <a href="{{ route('admin.products.show', $p) }}" class="d-flex align-items-center gap-2 text-reset">
                                    <img src="{{ $p->image_url }}" class="thumb" alt="" loading="lazy" decoding="async" width="44" height="44">
                                    <span><span class="fw-medium d-block">{{ $p->name }}</span>
                                        @unless ($p->is_active)<span class="badge bg-secondary">Inactive</span>@endunless
                                        @if ($p->is_featured)<span class="badge bg-warning-subtle text-warning">Featured</span>@endif
                                    </span>
                                </a>
                            </td>
                            <td>{{ $p->brand?->name ?? '—' }}<br><small class="text-muted">{{ $p->category?->name }}</small></td>
                            <td><small>{{ $p->variants->pluck('name')->implode(', ') }}</small></td>
                            <td class="num">{{ $prices->min() == $prices->max() ? money($prices->min()) : money($prices->min()).' – '.number_format($prices->max(), 2) }}</td>
                            <td class="num">
                                <span class="badge {{ $stock <= 0 ? 'bg-danger' : ($p->variants->contains(fn ($v) => $v->is_low_stock) ? 'bg-warning' : 'bg-success') }}">{{ $stock }}</span>
                            </td>
                            <td>{!! $p->show_on_website && $p->is_active ? '<span class="text-success">Shown</span>' : '<span class="text-muted">Hidden</span>' !!}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'view', 'href' => route('admin.products.show', $p)])
                                @include('partials.act', ['do' => 'edit', 'href' => route('admin.products.edit', $p)])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">No products found. <a href="{{ route('admin.products.create') }}">Add your first product</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $products->links() }}</div>
    </div>
@endsection
