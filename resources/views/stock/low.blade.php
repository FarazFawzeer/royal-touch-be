@extends('layouts.vertical', ['subtitle' => 'Low stock'])

@section('content')
    @include('partials.page-header', ['title' => 'Low & out of stock', 'subtitle' => 'Items at or below their alert level. Time to re-order.',
        'actions' => auth()->user()->canAccess('purchases') ? '<a href="'.route('admin.purchases.create').'" class="btn btn-primary">New purchase</a>' : null])

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Product</th><th>SKU</th><th>Brand</th><th class="num">In stock</th><th class="num">Alert at</th><th class="num">Last cost</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse ($variants as $v)
                        <tr>
                            <td><a href="{{ route('admin.products.show', $v->product_id) }}" class="fw-medium">{{ $v->full_name }}</a></td>
                            <td>{{ $v->sku }}</td>
                            <td>{{ $v->product->brand?->name }}</td>
                            <td class="num"><span class="badge fs-12 {{ $v->stock_qty <= 0 ? 'bg-danger' : 'bg-warning' }}">{{ $v->stock_qty <= 0 ? 'Out' : $v->stock_qty }}</span></td>
                            <td class="num">{{ $v->low_stock_threshold }}</td>
                            <td class="num">{{ money($v->cost_price) }}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'adjust', 'href' => route('admin.stock.adjust', ['variant' => $v->id])])
                                @if (auth()->user()->canAccess('purchases'))
                                    @include('partials.act', ['do' => 'buy', 'title' => 'Buy more (new purchase)', 'href' => route('admin.purchases.create')])
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Everything is above its alert level. 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $variants->links() }}</div>
    </div>
@endsection
