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
                    Swal.fire({ title: 'Are you sure?', text: msg, icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, continue', confirmButtonColor: '#e5484d', cancelButtonColor: '#869690' })
                        .then(r => r.isConfirmed && go());
                } else if (confirm(msg)) {
                    go();
                }
            });
        },
    };

    /** Phones: list tables show each row as a card. The layout is CSS; this fills in the labels (defined inline in the layout). */
    RT.stackTables = (root) => window.RTLabelTables && window.RTLabelTables(root);

    window.RT = RT;
    RT.bindConfirms();
    RT.stackTables();

    /**
     * List filters apply on their own: dropdowns and dates on change, the search box shortly
     * after typing stops. The list card is refreshed in place (no full page load), the
     * address bar keeps the filters, and focus stays in the search box.
     */
    let filterSeq = 0, filterAbort = null;
    const filterUrl = (form) => {
        const url = new URL(form.getAttribute('action') || location.pathname, location.origin);
        for (const [k, v] of new FormData(form)) if (String(v).trim() !== '') url.searchParams.append(k, String(v).trim());
        return url;
    };
    const loadList = async (form, url, push) => {
        const card = form.closest('.card');
        if (!card || form.dataset.autoFilter === 'reload') { location.href = url; return; }
        const idx = [...document.querySelectorAll('form[data-auto-filter]')].indexOf(form);
        const my = ++filterSeq;
        if (filterAbort) filterAbort.abort();
        filterAbort = new AbortController();
        card.classList.add('rt-loading');
        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: filterAbort.signal });
            if (!res.ok) throw new Error(res.status);
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            if (my !== filterSeq) return;
            const fresh = doc.querySelectorAll('form[data-auto-filter]')[idx]?.closest('.card');
            if (!fresh) throw new Error('no card');

            // Keep the live search box (focus, caret) and the phone "Filters" open state
            const live = document.activeElement && form.contains(document.activeElement) && document.activeElement.matches('input[type="search"], input[type="text"]') ? document.activeElement : null;
            const caret = live ? [live.selectionStart, live.selectionEnd] : null;
            const wasOpen = form.classList.contains('rt-open');
            if (live) {
                const slot = fresh.querySelector(`[name="${live.name}"]`);
                if (slot) { live.value = slot.value; slot.replaceWith(live); }
            }
            card.replaceChildren(...fresh.childNodes);
            card.classList.remove('rt-loading');
            if (live) { live.focus(); try { live.setSelectionRange(caret[0], caret[1]); } catch (e) {} }
            const newForm = card.querySelector('form[data-auto-filter]');
            if (newForm && wasOpen) newForm.classList.add('rt-open');
            history[push ? 'pushState' : 'replaceState']({ rtList: 1 }, '', url);
            initList(card);
        } catch (e) {
            if (e.name === 'AbortError') return;
            location.href = url;
        }
    };
    const initFilterForm = (form) => {
        if (form.dataset.rtReady) return;
        form.dataset.rtReady = 1;
        const search = form.querySelector('.rt-search input');
        const fields = form.querySelector('.rt-filter-fields');
        const go = (push) => loadList(form, filterUrl(form), push);

        // How many filters are on (ignores hidden inputs and the search box)
        const used = [...form.querySelectorAll('.rt-filter-fields select, .rt-filter-fields input')]
            .filter(el => new URLSearchParams(location.search).get(el.name));
        const anyUsed = used.length || (search && search.value);

        if (search && fields) {
            form.classList.add('has-search');
            const t = document.createElement('button');
            t.type = 'button';
            t.className = 'rt-filter-toggle';
            t.innerHTML = '<iconify-icon icon="solar:filter-outline"></iconify-icon>' + (used.length ? `<span class="rt-count">${used.length}</span>` : '');
            t.setAttribute('aria-label', 'Filters');
            t.addEventListener('click', () => form.classList.toggle('rt-open'));
            search.closest('.rt-search').after(t);
            if (used.length) form.classList.add('rt-open');
        }
        if (anyUsed && form.dataset.autoFilter !== 'reload') {
            const c = document.createElement('button');
            c.type = 'button';
            c.className = 'rt-filter-clear';
            c.innerHTML = '<iconify-icon icon="solar:close-circle-outline"></iconify-icon>Clear';
            c.addEventListener('click', () => {
                form.querySelectorAll('input:not([type="hidden"]), select').forEach(el => { el.value = ''; });
                const url = new URL(form.getAttribute('action') || location.pathname, location.origin);
                form.querySelectorAll('input[type="hidden"]').forEach(h => { if (h.value) url.searchParams.set(h.name, h.value); });
                loadList(form, url, true);
            });
            (fields || form).appendChild(c);
        }

        let timer = null, last = search ? search.value.trim() : '';
        form.addEventListener('change', (e) => {
            if (e.target === search) return;
            if (e.target.type === 'date' && e.target.value && !/^\d{4}-\d{2}-\d{2}$/.test(e.target.value)) return;
            go(true);
        });
        if (search) search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (search.value.trim() === last) return;
                last = search.value.trim();
                go(false);
            }, 350);
        });
        form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); if (search) last = search.value.trim(); go(true); });
    };
    const initList = (root) => {
        root.querySelectorAll('form[data-auto-filter]').forEach(initFilterForm);
        RT.stackTables(root);
        if (window.bootstrap) root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => bootstrap.Tooltip.getOrCreateInstance(el));
    };
    document.querySelectorAll('form[data-auto-filter]').forEach(initFilterForm);

    // Page links inside a filtered list load in place too
    document.addEventListener('click', (e) => {
        const a = e.target.closest('.card .pagination a[href]');
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
        const form = a.closest('.card').querySelector('form[data-auto-filter]');
        if (!form || form.dataset.autoFilter === 'reload') return;
        e.preventDefault();
        loadList(form, new URL(a.href), true);
        a.closest('.card').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    // Back/forward after in-place filtering: just reload that address
    window.addEventListener('popstate', (e) => { if (document.querySelector('form[data-auto-filter]')) location.reload(); });

    // Saving forms: once sent, lock the button so a second tap can't record it twice.
    // Runs last (bubble phase), so confirm dialogs and validation that cancel the send are respected.
    window.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || (form.method || '').toLowerCase() !== 'post' || form.hasAttribute('data-allow-resubmit')) return;
        if (form.target === '_blank') return;
        if (form.dataset.rtSending) { e.preventDefault(); return; }
        form.dataset.rtSending = 1;
        const btn = e.submitter || form.querySelector('[type="submit"], button:not([type])');
        if (btn) {
            // Keep the clicked button's name/value in the request before disabling it
            if (btn.name) { const h = document.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value; form.appendChild(h); }
            setTimeout(() => { btn.disabled = true; btn.classList.add('disabled'); }, 0);
        }
        // If the page is still here after a while (e.g. a file download), allow sending again
        setTimeout(() => { delete form.dataset.rtSending; if (btn) { btn.disabled = false; btn.classList.remove('disabled'); } }, 8000);
    });
    // Coming back with the browser's Back button: unlock everything
    window.addEventListener('pageshow', (e) => { if (e.persisted) document.querySelectorAll('form[data-rt-sending]').forEach(f => { delete f.dataset.rtSending; f.querySelectorAll('[disabled].disabled').forEach(b => { b.disabled = false; b.classList.remove('disabled'); }); }); });

    // "Install app" (home screen). Android/desktop Chrome & Edge give a prompt; iPhone needs Share > Add to Home Screen.
    (function () {
        const btns = document.querySelectorAll('[data-rt-install]');
        if (!btns.length) return;
        const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        if (standalone) return; // already running as the installed app
        const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        let deferred = null;
        const show = () => btns.forEach(b => b.classList.remove('d-none'));
        const hide = () => btns.forEach(b => b.classList.add('d-none'));

        window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); deferred = e; show(); });
        window.addEventListener('appinstalled', () => { deferred = null; hide(); });
        if (isIOS) show();

        btns.forEach(b => b.addEventListener('click', async () => {
            if (deferred) {
                deferred.prompt();
                const { outcome } = await deferred.userChoice;
                if (outcome === 'accepted') hide();
                deferred = null;
                return;
            }
            const msg = 'In Safari, tap the Share button, then choose "Add to Home Screen".';
            if (window.Swal) Swal.fire({ title: 'Install on iPhone', html: '1. Tap <b>Share</b> &#x2191; at the bottom of Safari<br>2. Choose <b>Add to Home Screen</b><br>3. Tap <b>Add</b>', icon: 'info', confirmButtonColor: '#13735f' });
            else alert(msg);
        }));
    })();

    // Smooth colour fade when switching light/dark
    const themeBtn = document.getElementById('light-dark-mode');
    if (themeBtn) themeBtn.addEventListener('click', () => {
        document.documentElement.classList.add('rt-theme-fade');
        setTimeout(() => document.documentElement.classList.remove('rt-theme-fade'), 450);
    }, true);

    // Bottom-bar "Menu" opens the slide-in sidebar
    document.querySelectorAll('[data-rt-menu]').forEach((btn) => btn.addEventListener('click', () => {
        const toggle = document.querySelector('.button-toggle-menu');
        if (toggle) toggle.click();
    }));
})();
