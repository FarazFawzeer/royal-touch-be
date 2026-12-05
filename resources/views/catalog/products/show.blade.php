@extends('layouts.vertical', ['subtitle' => $product->name])

@section('content')
    @include('partials.page-header', [
        'title' => $product->name,
        'subtitle' => collect([$product->brand?->name, $product->category?->full_name])->filter()->implode(' · '),
        'actions' => '<a href="'.route('admin.products.edit', $product).'" class="btn btn-primary">Edit</a>'
            .(auth()->user()->canAccess('purchases') ? '<a href="'.route('admin.purchases.create').'" class="btn btn-light">Buy stock</a>' : '')
            .(auth()->user()->canAccess('stock') ? '<a href="'.route('admin.stock.adjust', ['variant' => $product->variants->first()?->id]).'" class="btn btn-light">Adjust stock</a>' : ''),
    ])

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="{{ $product->image_url }}" class="img-fluid rounded mb-3" style="max-height:260px" alt="">
                    @if ($product->images->count())
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            @foreach ($product->images as $img)<img src="{{ $img->url }}" class="thumb" alt="" loading="lazy" decoding="async">@endforeach
                        </div>
                    @endif
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span>Status</span>{!! $product->is_active ? '<span class="text-success">Active</span>' : '<span class="text-muted">Inactive</span>' !!}</li>
                    <li class="list-group-item d-flex justify-content-between"><span>Website</span>{!! $product->show_on_website ? '<span class="text-success">Shown when in stock</span>' : '<span class="text-muted">Hidden</span>' !!}</li>
                    <li class="list-group-item d-flex justify-content-between"><span>Total in stock</span><b>{{ $product->total_stock }}</b></li>
                </ul>
                @if ($product->short_description || $product->description)
                    <div class="card-body border-top">
                        <p class="fw-medium">{{ $product->short_description }}</p>
                        <div class="text-muted small" style="white-space: pre-line">{{ $product->description }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">{{ $product->variant_label }}s</h5></div>
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>{{ $product->variant_label }}</th><th>SKU / Barcode</th><th class="num">Retail</th><th class="num">Wholesale</th><th class="num">Last cost</th><th class="num">Stock</th></tr></thead>
                        <tbody>
                            @foreach ($product->variants as $v)
                                <tr>
                                    <td class="fw-medium">{{ $v->name }} @unless ($v->is_active)<span class="badge bg-secondary">Inactive</span>@endunless</td>
                                    <td>{{ $v->sku }}<br><small class="text-muted">{{ $v->barcode }}</small></td>
                                    <td class="num">{{ money($v->retail_price) }}</td>
                                    <td class="num">{{ money($v->wholesale_price) }}</td>
                                    <td class="num">{{ money($v->cost_price) }}</td>
                                    <td class="num"><span class="badge {{ $v->stock_qty <= 0 ? 'bg-danger' : ($v->is_low_stock ? 'bg-warning' : 'bg-success') }} fs-12">{{ $v->stock_qty }}</span></td>
                                </tr>
                                @if ($v->batches->count())
                                    <tr class="bg-light bg-opacity-50"><td colspan="6" class="small py-1">
                                        <span class="text-muted">Batches:</span>
                                        @foreach ($v->batches as $b)
                                            <span class="me-3">{{ $b->qty_remaining }} pcs
                                                @if ($b->expiry_date)
                                                    · exp <span class="{{ $b->expiry_date->isPast() ? 'text-danger fw-bold' : ($b->expiry_date->lte(now()->addDays((int) setting('expiry_alert_days', 60))) ? 'text-warning fw-bold' : '') }}">{{ $b->expiry_date->format('d M Y') }}</span>
                                                @endif
                                                @if ($b->batch_no)· #{{ $b->batch_no }}@endif
                                            </span>
                                        @endforeach
                                    </td></tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Recent stock changes</h5></div>
                <div class="table-responsive">
                    <table class="table table-sm table-centered mb-0">
                        <thead class="table-light"><tr><th>When</th><th>Item</th><th>Type</th><th class="num">Qty</th><th>Note</th><th>By</th></tr></thead>
                        <tbody>
                            @forelse ($movements as $m)
                                <tr>
                                    <td><small>{{ $m->created_at->format('d M Y H:i') }}</small></td>
                                    <td><small>{{ $m->variant?->name }}</small></td>
                                    <td><small>{{ $m->type_label }}</small></td>
                                    <td class="num {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                                    <td><small>{{ $m->note }}</small></td>
                                    <td><small>{{ $m->user?->name }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No stock changes yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
