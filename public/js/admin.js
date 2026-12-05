/* Royal Touch Cosmetics admin helpers (no build step needed). */
(function () {
    const cfg = window.RT_CONFIG || {};

    const RT = {
        money(v) {
            const n = Number(v || 0);
            return (cfg.currency || 'Rs.') + ' ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        num(v) { const n = parseFloat(v); return isNaN(n) ? 0 : n; },
        esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); },

        /**
         * Attach a product search box. Enter picks the top result, so a barcode scanner
         * (which types the code then presses Enter) adds the item straight away.
         * opts: { input, onSelect(item), inStock: bool, priceField: 'retail_price'|'wholesale_price'|'cost_price' }
         */
        itemPicker(opts) {
            const input = typeof opts.input === 'string' ? document.querySelector(opts.input) : opts.input;
            if (!input) return;
            const wrap = document.createElement('div');
            wrap.className = 'rt-picker';
            input.parentNode.insertBefore(wrap, input);
            wrap.appendChild(input);
            const box = document.createElement('div');
            box.className = 'rt-picker-results';
            wrap.appendChild(box);

            let items = [], active = 0, timer = null, seq = 0;

            const render = () => {
                if (!items.length) {
                    box.innerHTML = '<div class="rt-picker-item text-muted">No matching products</div>';
                } else {
                    box.innerHTML = items.map((it, i) => `
                        <div class="rt-picker-item ${i === active ? 'active' : ''}" data-i="${i}">
                            <div><div class="fw-medium">${RT.esc(it.name)}</div><small>${RT.esc(it.sku)}${it.barcode ? ' · ' + RT.esc(it.barcode) : ''}</small></div>
                            <div class="text-end"><div>${RT.money(it[opts.priceField || 'retail_price'])}</div>
                            <small class="${it.stock > 0 ? 'text-success' : 'text-danger'}">${it.stock} in stock</small></div>
                        </div>`).join('');
                }
                box.classList.add('show');
            };
            const choose = (i) => {
                const it = items[i];
                if (!it) return;
                opts.onSelect(it);
                input.value = '';
                items = [];
                box.classList.remove('show');
                input.focus();
            };
            const search = async (q, pickFirst) => {
                const my = ++seq;
                const url = new URL(cfg.variantSearchUrl, location.origin);
                url.searchParams.set('q', q);
                if (opts.inStock) url.searchParams.set('in_stock', 1);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (my !== seq) return;
                items = await res.json();
                active = 0;
                if (pickFirst && items.length && (items[0].barcode === q || items[0].sku === q || items.length === 1)) {
                    choose(0);
                } else {
                    render();
                }
            };

            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 1) { box.classList.remove('show'); return; }
                timer = setTimeout(() => search(q, false), 200);
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') { active = Math.min(active + 1, items.length - 1); render(); e.preventDefault(); }
                else if (e.key === 'ArrowUp') { active = Math.max(active - 1, 0); render(); e.preventDefault(); }
                else if (e.key === 'Escape') { box.classList.remove('show'); }
                else if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(timer);
                    const q = input.value.trim();
                    if (box.classList.contains('show') && items.length) choose(active);
                    else if (q) search(q, true);
                }
            });
            box.addEventListener('mousedown', (e) => {
                const el = e.target.closest('[data-i]');
                if (el) { e.preventDefault(); choose(+el.dataset.i); }
            });
            input.addEventListener('blur', () => setTimeout(() => box.classList.remove('show'), 150));
        },

        /** Confirm before submitting forms marked data-confirm="message". */
        bindConfirms() {
            document.addEventListener('submit', (e) => {
                const form = e.target;
                const msg = form.dataset.confirm;
                if (!msg || form.dataset.confirmed) return;
                e.preventDefault();
                const go = () => { form.dataset.confirmed = 1; form.submit(); };
                if (window.Swal) {
                    Swal.fire({ title: 'Are you sure?', text: msg, icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, continue', confirmButtonColor: '#d33' })
                        .then(r => r.isConfirmed && go());
                } else if (confirm(msg)) {
                    go();
                }
            });
        },
    };

    window.RT = RT;
    RT.bindConfirms();
})();
