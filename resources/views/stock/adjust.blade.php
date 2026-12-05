@extends('layouts.vertical', ['subtitle' => 'Adjust stock'])

@section('content')
    @include('partials.page-header', ['title' => 'Adjust stock', 'subtitle' => 'Correct stock after a count, or write off damaged, expired or lost items. To add bought stock, use Buying.'])

    <div class="card" style="max-width: 720px">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.stock.adjust.store') }}" id="adjustForm">
                @csrf
                <input type="hidden" name="variant_id" id="variant_id" value="{{ old('variant_id', $variant?->id) }}">
                <div class="mb-3">
                    <label class="form-label">Product *</label>
                    <div id="chosen" class="alert alert-light d-flex justify-content-between align-items-center {{ $variant ? '' : 'd-none' }}">
                        <span id="chosenName">{{ $variant?->full_name }} <small class="text-muted">— {{ $variant?->stock_qty }} in stock</small></span>
                        <button type="button" class="btn btn-sm btn-light" id="change">Change</button>
                    </div>
                    <input id="itemSearch" class="form-control {{ $variant ? 'd-none' : '' }}" placeholder="Search product, SKU or scan barcode" autocomplete="off">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Change *</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="direction" value="remove" id="dirRemove" @checked(old('direction', 'remove') === 'remove')>
                            <label class="btn btn-outline-danger" for="dirRemove">− Remove</label>
                            <input type="radio" class="btn-check" name="direction" value="add" id="dirAdd" @checked(old('direction') === 'add')>
                            <label class="btn btn-outline-success" for="dirAdd">+ Add</label>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3"><label class="form-label">Quantity *</label><input type="number" min="1" name="quantity" class="form-control" value="{{ old('quantity', 1) }}" required></div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason *</label>
                    <select name="reason" class="form-select" required>
                        @foreach (['Damaged', 'Expired', 'Lost / stolen', 'Stock count correction', 'Free sample / tester', 'Own use', 'Customer return (good condition)', 'Other'] as $r)
                            <option @selected(old('reason') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row" id="addFields">
                    <div class="col-md-6 mb-3"><label class="form-label">Expiry date <small class="text-muted">(when adding)</small></label><input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Batch no. <small class="text-muted">(when adding)</small></label><input name="batch_no" class="form-control" value="{{ old('batch_no') }}"></div>
                </div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" class="form-control" maxlength="200" value="{{ old('note') }}"></div>
                <p class="small text-muted">Removing takes stock from the batch that expires first.</p>
                <button class="btn btn-primary">Save adjustment</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    const search = document.getElementById('itemSearch'), chosen = document.getElementById('chosen');
    RT.itemPicker({ input: search, onSelect: it => {
        document.getElementById('variant_id').value = it.id;
        document.getElementById('chosenName').innerHTML = RT.esc(it.name) + ` <small class="text-muted">— ${it.stock} in stock</small>`;
        chosen.classList.remove('d-none'); search.classList.add('d-none');
    }});
    document.getElementById('change').addEventListener('click', () => { chosen.classList.add('d-none'); search.classList.remove('d-none'); search.focus(); });
    const toggle = () => document.getElementById('addFields').style.display = document.getElementById('dirAdd').checked ? '' : 'none';
    document.querySelectorAll('[name=direction]').forEach(r => r.addEventListener('change', toggle)); toggle();
    document.getElementById('adjustForm').addEventListener('submit', e => {
        if (!document.getElementById('variant_id').value) { e.preventDefault(); alert('Choose a product first.'); }
    });
})();
</script>
@endsection
