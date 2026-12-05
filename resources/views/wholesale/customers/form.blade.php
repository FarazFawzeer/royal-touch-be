@extends('layouts.vertical', ['subtitle' => $customer->exists ? 'Edit customer' : 'Add customer'])

@section('content')
    @include('partials.page-header', ['title' => $customer->exists ? 'Edit customer' : 'Add customer'])

    <div class="card" style="max-width: 820px">
        <div class="card-body">
            <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}">
                @csrf
                @if ($customer->exists) @method('PUT') @endif
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Customer type *</label>
                        <select name="type" class="form-select" required>
                            <option value="wholesale" @selected(old('type', $customer->type) === 'wholesale')>Wholesale (shops, resellers)</option>
                            <option value="retail" @selected(old('type', $customer->type) === 'retail')>Retail</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3"><label class="form-label">Business / shop name</label><input name="business_name" class="form-control" value="{{ old('business_name', $customer->business_name) }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Contact name *</label><input name="name" class="form-control" value="{{ old('name', $customer->name) }}" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $customer->phone) }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">City</label><input name="city" class="form-control" value="{{ old('city', $customer->city) }}"></div>
                    <div class="col-12 mb-3"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $customer->address) }}</textarea></div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Credit limit</label>
                        <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}">
                        <small class="text-muted">0 = no limit. You'll be warned when an invoice goes over.</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Opening balance</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}">
                        <small class="text-muted">Amount they already owed before using this system.</small>
                    </div>
                    <div class="col-12 mb-3"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-control">{{ old('notes', $customer->notes) }}</textarea></div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $customer->is_active))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
                <button class="btn btn-primary">Save customer</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
@endsection
