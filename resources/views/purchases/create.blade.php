@extends('layouts.vertical', ['subtitle' => 'New purchase'])

@section('content')
    @include('partials.page-header', ['title' => 'New purchase', 'subtitle' => 'Record stock bought from a supplier. Stock goes up as soon as you save.'])

    <form method="POST" action="{{ route('admin.purchases.store') }}" id="purchaseForm">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Supplier *</label>
                        <select name="supplier_id" class="form-select" required>
                            <option value="">Choose supplier</option>
                            @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id', request('supplier')) == $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                        <small><a href="{{ route('admin.suppliers.create') }}" target="_blank">+ New supplier</a></small>
                    </div>
                    <div class="col-md-4 mb-3"><label class="form-label">Purchase date *</label><input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', today()->toDateString()) }}" required></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Supplier's invoice / bill no.</label><input name="supplier_invoice_no" class="form-control" value="{{ old('supplier_invoice_no') }}"></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <label class="form-label">Add products</label>
                <input id="itemSearch" class="form-control" placeholder="Type product name, SKU, or scan barcode…" autocomplete="off">
            </div>
            <div class="table-responsive">
                <table class="table line-items mb-0">
                    <thead class="table-light"><tr><th>Product</th><th style="width:110px">Qty</th><th style="width:140px">Cost each</th><th style="width:140px">Batch no.</th><th style="width:160px">Expiry date</th><th class="num" style="width:140px">Line total</th><th></th></tr></thead>
                    <tbody id="items"><tr class="empty"><td colspan="7" class="text-center text-muted py-4">Search above to add products.</td></tr></tbody>
                </table>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="4" class="form-control">{{ old('notes') }}</textarea>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><b id="subtotal">—</b></div>
                    <div class="d-flex justify-content-between align-items-center mb-2"><span>Discount</span><input type="number" step="0.01" min="0" name="discount" class="form-control w-50 text-end calc" value="{{ old('discount', 0) }}"></div>
                    <div class="d-flex justify-content-between align-items-center mb-2"><span>Shipping / transport</span><input type="number" step="0.01" min="0" name="shipping" class="form-control w-50 text-end calc" value="{{ old('shipping', 0) }}"></div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3 fs-5"><span>Total</span><b id="total">—</b></div>
                    <div class="row g-2">
                        <div class="col-7"><label class="form-label small">Paid now</label><input type="number" step="0.01" min="0" name="paid_amount" class="form-control" value="{{ old('paid_amount', 0) }}"></div>
                        <div class="col-5"><label class="form-label small">Paid by</label>
                            <select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="cheque">Cheque</option><option value="card">Card</option></select>
                        </div>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 mt-3">Save purchase &amp; add stock</button>
                </div></div>
            </div>
        </div>
    </form>
@endsection

@section('scripts')
<script>
(function () {
    const tbody = document.getElementById('items');
    let idx = 0;

    function recalc() {
        let sub = 0;
        tbody.querySelectorAll('tr[data-row]').forEach(tr => {
            const line = RT.num(tr.querySelector('.qty').value) * RT.num(tr.querySelector('.cost').value);
            tr.querySelector('.line').textContent = RT.money(line);
            sub += line;
        });
        const total = Math.max(0, sub - RT.num(document.querySelector('[name=discount]').value) + RT.num(document.querySelector('[name=shipping]').value));
        document.getElementById('subtotal').textContent = RT.money(sub);
        document.getElementById('total').textContent = RT.money(total);
    }

    function addItem(it, preset = {}) {
        tbody.querySelector('.empty')?.remove();
        const i = idx++;
        const tr = document.createElement('tr');
        tr.dataset.row = 1;
        tr.innerHTML = `
            <td><input type="hidden" name="items[${i}][variant_id]" value="${it.id}">
                <div class="fw-medium">${RT.esc(it.name)}</div><small class="text-muted">${RT.esc(it.sku)} · now ${it.stock} in stock</small></td>
            <td><input type="number" min="1" name="items[${i}][quantity]" class="form-control qty" value="${RT.esc(preset.quantity ?? 1)}" required></td>
            <td><input type="number" min="0" step="0.01" name="items[${i}][unit_cost]" class="form-control cost" value="${RT.esc(preset.unit_cost ?? it.cost_price ?? 0)}" required></td>
            <td><input name="items[${i}][batch_no]" class="form-control" value="${RT.esc(preset.batch_no ?? '')}"></td>
            <td><input type="date" name="items[${i}][expiry_date]" class="form-control" value="${RT.esc(preset.expiry_date ?? '')}"></td>
            <td class="num line">—</td>
            <td><button type="button" class="btn btn-sm btn-soft-danger remove">✕</button></td>`;
        tbody.appendChild(tr);
        recalc();
        tr.querySelector('.qty').select();
    }

    RT.itemPicker({ input: '#itemSearch', priceField: 'cost_price', onSelect: addItem });
    tbody.addEventListener('input', recalc);
    document.querySelectorAll('.calc').forEach(el => el.addEventListener('input', recalc));
    tbody.addEventListener('click', e => { if (e.target.closest('.remove')) { e.target.closest('tr').remove(); recalc(); } });
    document.getElementById('purchaseForm').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });

    // Re-fill rows after a validation error.
    const old = @json(old('items', []));
    const oldItems = @json(collect(old('items', []))->pluck('variant_id')->filter()->isNotEmpty()
        ? \App\Models\ProductVariant::with('product')->whereIn('id', collect(old('items'))->pluck('variant_id'))->get()->keyBy('id')->map->toPickerArray()
        : []);
    Object.values(old).forEach(row => oldItems[row.variant_id] && addItem(oldItems[row.variant_id], row));
})();
</script>
@endsection
