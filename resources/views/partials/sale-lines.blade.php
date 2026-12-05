{{--
    Shared line-items editor for orders and invoices.
    Params: $priceField ('retail_price' | 'wholesale_price'), $existing (array of rows: variant_id, quantity, unit_price),
            $checkStock (bool) — warn when qty is more than in stock.
    Fires a "lines:change" event on document with the subtotal. The page must render @stack('line-scripts').
--}}
@php
    $rows = collect(old('items', $existing ?? []))->values();
    $pickerItems = $rows->pluck('variant_id')->filter()->isNotEmpty()
        ? \App\Models\ProductVariant::withTrashed()->with('product')->whereIn('id', $rows->pluck('variant_id'))->get()->keyBy('id')->map->toPickerArray()
        : collect();
@endphp
<div class="card">
    <div class="card-header">
        <label class="form-label">Add products</label>
        <input id="itemSearch" class="form-control" placeholder="Type product name, SKU, or scan barcode…" autocomplete="off">
    </div>
    <div class="table-responsive">
        <table class="table line-items mb-0">
            <thead class="table-light"><tr><th>Product</th><th style="width:110px">Qty</th><th style="width:150px">Price each</th><th class="num" style="width:150px">Line total</th><th style="width:50px"></th></tr></thead>
            <tbody id="lines"><tr class="empty"><td colspan="5" class="text-center text-muted py-4">Search above to add products.</td></tr></tbody>
        </table>
    </div>
</div>

@push('line-scripts')
<script>
(function () {
    const priceField = @json($priceField);
    const checkStock = @json($checkStock ?? true);
    const tbody = document.getElementById('lines');
    let idx = 0;

    function recalc() {
        let sub = 0;
        tbody.querySelectorAll('tr[data-row]').forEach(tr => {
            const qty = RT.num(tr.querySelector('.qty').value);
            const line = qty * RT.num(tr.querySelector('.price').value);
            tr.querySelector('.line').textContent = RT.money(line);
            tr.querySelector('.stock-warn').classList.toggle('d-none', !checkStock || qty <= +tr.dataset.stock);
            sub += line;
        });
        document.dispatchEvent(new CustomEvent('lines:change', { detail: { subtotal: sub } }));
    }

    function add(it, preset = {}) {
        // Same item again: bump its quantity instead of adding a second row.
        const existing = tbody.querySelector(`tr[data-variant="${it.id}"]`);
        if (existing && !preset.quantity) {
            const q = existing.querySelector('.qty'); q.value = RT.num(q.value) + 1; recalc(); return;
        }
        tbody.querySelector('.empty')?.remove();
        const i = idx++;
        const tr = document.createElement('tr');
        tr.dataset.row = 1; tr.dataset.variant = it.id; tr.dataset.stock = it.stock;
        tr.innerHTML = `
            <td><input type="hidden" name="items[${i}][variant_id]" value="${it.id}">
                <div class="fw-medium">${RT.esc(it.name)}</div>
                <small class="text-muted">${RT.esc(it.sku)} · ${it.stock} in stock</small>
                <small class="text-danger d-none stock-warn"> — more than in stock</small></td>
            <td><input type="number" min="1" name="items[${i}][quantity]" class="form-control qty" value="${RT.esc(preset.quantity ?? 1)}" required></td>
            <td><input type="number" min="0" step="0.01" name="items[${i}][unit_price]" class="form-control price" value="${RT.esc(preset.unit_price ?? it[priceField])}" required></td>
            <td class="num line">—</td>
            <td><button type="button" class="btn btn-sm btn-soft-danger remove">✕</button></td>`;
        tbody.appendChild(tr);
        recalc();
    }

    RT.itemPicker({ input: '#itemSearch', priceField, onSelect: it => add(it) });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', e => { if (e.target.closest('.remove')) { e.target.closest('tr').remove(); recalc(); } });
    tbody.closest('form').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });

    const items = @json($pickerItems);
    (@json($rows)).forEach(r => items[r.variant_id] && add(items[r.variant_id], r));
    recalc();
})();
</script>
@endpush
