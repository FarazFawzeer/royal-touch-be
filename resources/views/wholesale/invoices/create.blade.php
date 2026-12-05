@extends('layouts.vertical', ['subtitle' => 'New wholesale invoice'])

@section('content')
    @include('partials.page-header', ['title' => 'New wholesale invoice', 'subtitle' => 'Uses wholesale prices. Stock goes down as soon as you save.'])

    <form method="POST" action="{{ route('admin.invoices.store') }}">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-5 mb-3">
                        <label class="form-label">Wholesale customer *</label>
                        <select name="customer_id" id="customer_id" class="form-select" required>
                            <option value="">Choose customer</option>
                            @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $selectedCustomer) == $c->id)>{{ $c->business_name ?: $c->name }}{{ $c->phone ? ' — '.$c->phone : '' }}</option>@endforeach
                        </select>
                        <small><a href="{{ route('admin.customers.create', ['type' => 'wholesale']) }}" target="_blank">+ New wholesale customer</a></small>
                        <div id="creditInfo" class="small mt-1"></div>
                    </div>
                    <div class="col-md-3 mb-3"><label class="form-label">Invoice date *</label><input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', today()->toDateString()) }}" required></div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Due date</label>
                        <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date', today()->addDays(30)->toDateString()) }}">
                        <div class="btn-group btn-group-sm mt-1">@foreach ([0 => 'Now', 7 => '7d', 14 => '14d', 30 => '30d', 60 => '60d'] as $d => $l)<button type="button" class="btn btn-light due" data-days="{{ $d }}">{{ $l }}</button>@endforeach</div>
                    </div>
                </div>
            </div>
        </div>

        @include('partials.sale-lines', ['priceField' => 'wholesale_price', 'existing' => []])

        <div class="row">
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <label class="form-label">Notes (printed on invoice)</label>
                    <textarea name="notes" rows="4" class="form-control">{{ old('notes') }}</textarea>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><b id="subtotal">—</b></div>
                    <div class="d-flex justify-content-between align-items-center mb-2"><span>Discount</span><input type="number" step="0.01" min="0" name="discount" class="form-control w-50 text-end calc" value="{{ old('discount', 0) }}"></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-4 mb-3"><span>Total</span><b id="total">—</b></div>
                    <div class="row g-2">
                        <div class="col-7"><label class="form-label small">Paid now</label><input type="number" step="0.01" min="0" name="paid_now" class="form-control" value="{{ old('paid_now', 0) }}"></div>
                        <div class="col-5"><label class="form-label small">Paid by</label>
                            <select name="payment_method" class="form-select">@foreach (\App\Models\CustomerPayment::METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    </div>
                    <div id="creditWarn" class="alert alert-warning mt-3 mb-0 d-none"></div>
                    <button class="btn btn-primary btn-lg w-100 mt-3">Create invoice</button>
                </div></div>
            </div>
        </div>
    </form>
@endsection

@section('scripts')
    @stack('line-scripts')
    <script>
    (function () {
        const credit = @json($credit);
        let sub = 0;
        const sel = document.getElementById('customer_id');

        function update() {
            const total = Math.max(0, sub - RT.num(document.querySelector('[name=discount]').value));
            document.getElementById('subtotal').textContent = RT.money(sub);
            document.getElementById('total').textContent = RT.money(total);

            const c = credit[sel.value];
            const info = document.getElementById('creditInfo'), warn = document.getElementById('creditWarn');
            info.innerHTML = c ? `Currently owes <b class="${c.balance > 0 ? 'text-danger' : ''}">${RT.money(c.balance)}</b>` + (c.limit > 0 ? ` · limit ${RT.money(c.limit)}` : '') : '';
            const after = c ? c.balance + total - RT.num(document.querySelector('[name=paid_now]').value) : 0;
            if (c && c.limit > 0 && after > c.limit) {
                warn.textContent = `This invoice takes the customer to ${RT.money(after)}, over their credit limit of ${RT.money(c.limit)}.`;
                warn.classList.remove('d-none');
            } else warn.classList.add('d-none');
        }

        document.addEventListener('lines:change', e => { sub = e.detail.subtotal; update(); });
        document.querySelectorAll('.calc, [name=paid_now]').forEach(el => el.addEventListener('input', update));
        sel.addEventListener('change', update);
        document.querySelectorAll('.due').forEach(b => b.addEventListener('click', () => {
            const d = new Date(document.querySelector('[name=invoice_date]').value || Date.now());
            d.setDate(d.getDate() + +b.dataset.days);
            document.getElementById('due_date').value = d.toISOString().slice(0, 10);
        }));
        update();
    })();
    </script>
@endsection
