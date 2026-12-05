@extends('layouts.vertical', ['subtitle' => $product->exists ? 'Edit product' : 'Add product'])

@php
    $variants = old('variants', $product->exists
        ? $product->variants->map(fn ($v) => $v->only(['id', 'name', 'sku', 'barcode', 'retail_price', 'wholesale_price', 'low_stock_threshold', 'is_active']))->all()
        : [['name' => 'Standard', 'low_stock_threshold' => $lowStockDefault, 'is_active' => 1]]);
@endphp

@section('content')
    @include('partials.page-header', ['title' => $product->exists ? 'Edit: '.$product->name : 'Add product'])

    <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Product details</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Product name *</label>
                            <input name="name" class="form-control" value="{{ old('name', $product->name) }}" required placeholder="e.g. Vitamin C Brightening Serum">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Brand</label>
                                <select name="brand_id" class="form-select">
                                    <option value="">— None —</option>
                                    @foreach ($brands as $b)<option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id) == $b->id)>{{ $b->name }}</option>@endforeach
                                </select>
                                <small><a href="{{ route('admin.brands.index') }}" target="_blank">+ Add a brand</a></small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">— None —</option>
                                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->full_name }}</option>@endforeach
                                </select>
                                <small><a href="{{ route('admin.categories.index') }}" target="_blank">+ Add a category</a></small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Short description <small class="text-muted">(shown on product cards)</small></label>
                            <input name="short_description" class="form-control" maxlength="500" value="{{ old('short_description', $product->short_description) }}">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Full description</label>
                            <textarea name="description" rows="5" class="form-control" placeholder="Benefits, how to use, ingredients...">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0">Sizes / shades &amp; prices</h5>
                            <small class="text-muted">One row per size or shade. Leave SKU empty to create one automatically.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0 small">Called</label>
                            <select name="variant_label" class="form-select form-select-sm" style="width:auto">
                                @foreach (['Size', 'Shade', 'Volume', 'Colour', 'Pack', 'Type'] as $l)<option @selected(old('variant_label', $product->variant_label) === $l)>{{ $l }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm line-items mb-0" id="variantsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width:130px">Name *</th><th>SKU</th><th>Barcode</th>
                                    <th>Retail price *</th><th>Wholesale price</th><th title="Alert when stock reaches this">Low alert</th>
                                    @unless ($product->exists)<th class="table-info">Opening qty</th><th class="table-info">Cost each</th><th class="table-info">Expiry</th>@endunless
                                    <th>Active</th><th></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="card-body pt-2">
                        <button type="button" class="btn btn-sm btn-soft-primary" id="addVariant">+ Add size / shade</button>
                        @unless ($product->exists)
                            <small class="text-muted ms-2">Opening qty is for stock you already have. New stock should be entered through <b>Buying</b>.</small>
                        @endunless
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Visibility</h5></div>
                    <div class="card-body">
                        @foreach ([
                            'is_active' => ['Active', 'Can be sold in the shop and in orders'],
                            'show_on_website' => ['Show on website', 'Shown to customers when in stock'],
                            'is_featured' => ['Featured', 'Highlighted on the website home page'],
                            'track_expiry' => ['Track expiry dates', 'Ask for expiry when buying stock'],
                        ] as $field => [$label, $help])
                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input class="form-check-input" type="checkbox" name="{{ $field }}" value="1" id="{{ $field }}" @checked(old($field, $product->$field))>
                                <label class="form-check-label" for="{{ $field }}">{{ $label }}<br><small class="text-muted">{{ $help }}</small></label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Photos</h5></div>
                    <div class="card-body">
                        @if ($product->image)
                            <img src="{{ $product->image_url }}" class="thumb-lg mb-2" alt="">
                        @endif
                        <label class="form-label">Main photo</label>
                        <input type="file" name="image" class="form-control mb-3" accept="image/*">

                        <label class="form-label">More photos</label>
                        <input type="file" name="gallery[]" class="form-control" accept="image/*" multiple>

                        @if ($product->exists && $product->images->count())
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                @foreach ($product->images as $img)
                                    <label class="text-center small">
                                        <img src="{{ $img->url }}" class="thumb d-block mb-1" alt="" loading="lazy" decoding="async">
                                        <input type="checkbox" name="remove_images[]" value="{{ $img->id }}"> remove
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-lg">{{ $product->exists ? 'Save changes' : 'Save product' }}</button>
                    <a href="{{ $product->exists ? route('admin.products.show', $product) : route('admin.products.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </form>

    @if ($product->exists)
        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-3 text-end" data-confirm="Remove this product? Sales history is kept.">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-soft-danger">Remove product</button>
        </form>
    @endif
@endsection

@section('scripts')
<script>
(function () {
    const isNew = @json(! $product->exists);
    const lowDefault = @json($lowStockDefault);
    const tbody = document.querySelector('#variantsTable tbody');
    let idx = 0;

    function addRow(v = {}) {
        const i = idx++;
        const tr = document.createElement('tr');
        const val = k => RT.esc(v[k] ?? '');
        tr.innerHTML = `
            <td>${v.id ? `<input type="hidden" name="variants[${i}][id]" value="${val('id')}">` : ''}
                <input name="variants[${i}][name]" class="form-control form-control-sm" value="${val('name')}" required placeholder="50ml / Shade 02"></td>
            <td><input name="variants[${i}][sku]" class="form-control form-control-sm" value="${val('sku')}" placeholder="auto"></td>
            <td><input name="variants[${i}][barcode]" class="form-control form-control-sm" value="${val('barcode')}" placeholder="scan"></td>
            <td><input name="variants[${i}][retail_price]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('retail_price')}" required></td>
            <td><input name="variants[${i}][wholesale_price]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('wholesale_price')}"></td>
            <td><input name="variants[${i}][low_stock_threshold]" type="number" min="0" class="form-control form-control-sm" style="min-width:60px" value="${RT.esc(v.low_stock_threshold ?? lowDefault)}"></td>
            ${isNew ? `
            <td class="table-info"><input name="variants[${i}][opening_qty]" type="number" min="0" class="form-control form-control-sm" value="${val('opening_qty')}"></td>
            <td class="table-info"><input name="variants[${i}][opening_cost]" type="number" step="0.01" min="0" class="form-control form-control-sm" value="${val('opening_cost')}"></td>
            <td class="table-info"><input name="variants[${i}][opening_expiry]" type="date" class="form-control form-control-sm" value="${val('opening_expiry')}"></td>` : ''}
            <td class="text-center"><input type="hidden" name="variants[${i}][is_active]" value="0">
                <input type="checkbox" class="form-check-input" name="variants[${i}][is_active]" value="1" ${(v.is_active ?? 1) == 1 ? 'checked' : ''}></td>
            <td><button type="button" class="btn btn-sm btn-soft-danger remove-row" title="Remove">✕</button></td>`;
        tbody.appendChild(tr);
    }

    (@json(array_values($variants))).forEach(addRow);
    document.getElementById('addVariant').addEventListener('click', () => addRow({ low_stock_threshold: lowDefault, is_active: 1 }));
    tbody.addEventListener('click', e => {
        if (e.target.closest('.remove-row')) {
            if (tbody.rows.length === 1) return alert('A product needs at least one size / shade.');
            e.target.closest('tr').remove();
        }
    });
    // Stop a barcode scanner's Enter key from submitting the form.
    tbody.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
})();
</script>
@endsection
