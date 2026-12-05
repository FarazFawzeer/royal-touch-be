<?php $__env->startSection('content'); ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 mb-3 gap-2">
        <h4 class="mb-0">Shop billing</h4>
        <div class="d-flex gap-3 align-items-center small text-muted">
            <span>Today: <b class="text-body"><?php echo e($todayCount); ?></b> sales · <b class="text-body"><?php echo e(money($todayTotal)); ?></b></span>
            <span><kbd>F2</kbd> scan · <kbd>F9</kbd> pay · <kbd>Esc</kbd> clear</span>
            <a href="<?php echo e(route('admin.pos.sales')); ?>" class="btn btn-sm btn-light">Sales history</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <input id="scan" class="form-control pos-scan" placeholder="Scan barcode or type product name…" autocomplete="off" autofocus>
                </div>
            </div>
            <div class="card pos-cart">
                <div class="table-responsive">
                    <table class="table table-centered mb-0">
                        <thead class="table-light"><tr><th>Item</th><th class="num" style="width:120px">Price</th><th style="width:150px" class="text-center">Qty</th><th class="num" style="width:140px">Total</th><th style="width:40px"></th></tr></thead>
                        <tbody id="cart"></tbody>
                    </table>
                </div>
                <div id="emptyCart" class="text-center text-muted py-5">
                    <iconify-icon icon="solar:scanner-outline" class="fs-48"></iconify-icon>
                    <p class="mt-2 mb-0">Scan a barcode to start a sale.</p>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Items</span><span id="count">0</span></div>
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span id="subtotal">—</span></div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Bill discount</span>
                        <div class="input-group input-group-sm w-50">
                            <input type="number" id="discount" class="form-control text-end" min="0" step="0.01" value="0">
                            <button type="button" class="btn btn-light" id="discPct" title="Treat as %">%</button>
                        </div>
                    </div>
                    <hr>
                    <div class="text-center mb-3"><div class="text-muted small">TOTAL</div><div class="pos-total" id="total">—</div></div>

                    <div class="btn-group w-100 mb-3" role="group">
                        <?php $__currentLoopData = ['cash' => 'Cash', 'card' => 'Card', 'bank_transfer' => 'Transfer']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <input type="radio" class="btn-check" name="pm" id="pm_<?php echo e($k); ?>" value="<?php echo e($k); ?>" <?php if($k === 'cash'): echo 'checked'; endif; ?>>
                            <label class="btn btn-outline-primary" for="pm_<?php echo e($k); ?>"><?php echo e($l); ?></label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>

                    <div id="cashBox">
                        <label class="form-label small">Cash given</label>
                        <input type="number" id="tendered" class="form-control form-control-lg text-end mb-2" min="0" step="0.01">
                        <div class="d-flex flex-wrap gap-1 mb-2" id="quickCash"></div>
                        <div class="d-flex justify-content-between fs-5"><span>Change</span><b id="change">—</b></div>
                    </div>

                    <button class="btn btn-success btn-lg w-100 mt-3" id="payBtn" disabled>Complete sale (F9)</button>
                    <button class="btn btn-light w-100 mt-2" id="clearBtn">Clear</button>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="autoPrint" checked>
                        <label class="form-check-label small" for="autoPrint">Print receipt after sale</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
(function () {
    const cart = []; // {id, name, sku, price, qty, stock}
    const $ = id => document.getElementById(id);
    let pct = false;

    const totals = () => {
        const sub = cart.reduce((s, l) => s + l.price * l.qty, 0);
        const d = RT.num($('discount').value);
        const disc = Math.min(sub, pct ? sub * d / 100 : d);
        return { sub, disc: Math.round(disc * 100) / 100, total: Math.max(0, Math.round((sub - disc) * 100) / 100) };
    };

    function render() {
        $('cart').innerHTML = cart.map((l, i) => `
            <tr>
                <td><div class="fw-medium">${RT.esc(l.name)}</div><small class="text-muted">${RT.esc(l.sku)} · ${l.stock} in stock</small>
                    ${l.qty > l.stock ? '<small class="text-danger d-block">Not enough stock</small>' : ''}</td>
                <td class="num"><input type="number" class="form-control form-control-sm text-end price" data-i="${i}" value="${l.price}" min="0" step="0.01"></td>
                <td><div class="input-group input-group-sm">
                    <button class="btn btn-light dec" data-i="${i}">−</button>
                    <input type="number" class="form-control text-center qty" data-i="${i}" value="${l.qty}" min="1">
                    <button class="btn btn-light inc" data-i="${i}">+</button></div></td>
                <td class="num fw-medium">${RT.money(l.price * l.qty)}</td>
                <td><button class="btn btn-sm btn-soft-danger del" data-i="${i}">✕</button></td>
            </tr>`).join('');
        $('emptyCart').style.display = cart.length ? 'none' : '';
        const t = totals();
        $('count').textContent = cart.reduce((s, l) => s + l.qty, 0);
        $('subtotal').textContent = RT.money(t.sub);
        $('total').textContent = RT.money(t.total);
        const cash = document.querySelector('[name=pm]:checked').value === 'cash';
        $('cashBox').style.display = cash ? '' : 'none';
        const tendered = $('tendered').value === '' ? t.total : RT.num($('tendered').value);
        $('change').textContent = RT.money(Math.max(0, tendered - t.total));
        $('change').classList.toggle('text-danger', cash && tendered < t.total);
        $('payBtn').disabled = !cart.length || cart.some(l => l.qty > l.stock) || (cash && tendered < t.total);
        const notes = [t.total, ...[500, 1000, 2000, 5000].filter(n => n > t.total)].slice(0, 4);
        $('quickCash').innerHTML = t.total ? notes.map(n => `<button class="btn btn-sm btn-light qc" data-v="${n}">${n === t.total ? 'Exact' : n.toLocaleString()}</button>`).join('') : '';
    }

    function add(it) {
        const found = cart.find(l => l.id === it.id);
        if (found) found.qty++;
        else cart.push({ id: it.id, name: it.name, sku: it.sku, price: it.retail_price, qty: 1, stock: it.stock });
        render();
    }

    RT.itemPicker({ input: '#scan', onSelect: add });

    $('cart').addEventListener('click', e => {
        const i = e.target.dataset.i; if (i === undefined) return;
        if (e.target.classList.contains('inc')) cart[i].qty++;
        if (e.target.classList.contains('dec')) cart[i].qty = Math.max(1, cart[i].qty - 1);
        if (e.target.classList.contains('del')) cart.splice(i, 1);
        render();
    });
    $('cart').addEventListener('change', e => {
        const i = e.target.dataset.i; if (i === undefined) return;
        if (e.target.classList.contains('qty')) cart[i].qty = Math.max(1, parseInt(e.target.value) || 1);
        if (e.target.classList.contains('price')) cart[i].price = Math.max(0, RT.num(e.target.value));
        render();
    });
    $('quickCash').addEventListener('click', e => { if (e.target.dataset.v) { $('tendered').value = e.target.dataset.v; render(); } });
    ['discount', 'tendered'].forEach(id => $(id).addEventListener('input', render));
    document.querySelectorAll('[name=pm]').forEach(r => r.addEventListener('change', render));
    $('discPct').addEventListener('click', () => { pct = !pct; $('discPct').classList.toggle('btn-primary', pct); render(); });

    function clear() { cart.length = 0; $('discount').value = 0; $('tendered').value = ''; render(); $('scan').focus(); }
    $('clearBtn').addEventListener('click', () => cart.length && confirm('Clear this sale?') && clear());

    async function pay() {
        if ($('payBtn').disabled) return;
        $('payBtn').disabled = true;
        const t = totals();
        const pm = document.querySelector('[name=pm]:checked').value;
        try {
            const res = await fetch(<?php echo json_encode(route('admin.pos.store'), 15, 512) ?>, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': RT_CONFIG.csrf },
                body: JSON.stringify({
                    items: cart.map(l => ({ variant_id: l.id, quantity: l.qty, unit_price: l.price })),
                    discount: t.disc,
                    payment_method: pm,
                    amount_tendered: pm === 'cash' ? ($('tendered').value === '' ? t.total : RT.num($('tendered').value)) : t.total,
                }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || Object.values(data.errors || {}).flat().join('\n') || 'Sale failed');
            if ($('autoPrint').checked) window.open(data.receipt_url, 'receipt', 'width=380,height=640');
            Swal.fire({ icon: 'success', title: data.sale_no, html: pm === 'cash' ? `Change: <b>${RT.money(data.change_due)}</b>` : 'Sale completed', timer: 2500, showConfirmButton: false });
            clear();
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Could not complete sale', text: err.message });
            render();
        }
    }
    $('payBtn').addEventListener('click', pay);

    document.addEventListener('keydown', e => {
        if (e.key === 'F2') { e.preventDefault(); $('scan').focus(); }
        if (e.key === 'F9') { e.preventDefault(); pay(); }
        if (e.key === 'Escape' && document.activeElement !== $('scan') && cart.length && confirm('Clear this sale?')) clear();
    });
    render();
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.vertical', ['subtitle' => 'POS'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\Personal Projects\Royal Touch Cosmetics\laravel-admin\resources\views/pos/index.blade.php ENDPATH**/ ?>