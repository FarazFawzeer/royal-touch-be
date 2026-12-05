@extends('layouts.vertical', ['subtitle' => $supplier->exists ? 'Edit supplier' : 'Add supplier'])

@section('content')
    @include('partials.page-header', ['title' => $supplier->exists ? 'Edit supplier' : 'Add supplier'])

    <div class="card" style="max-width: 760px">
        <div class="card-body">
            <form method="POST" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}">
                @csrf
                @if ($supplier->exists) @method('PUT') @endif
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Supplier / company name *</label><input name="name" class="form-control" value="{{ old('name', $supplier->name) }}" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Contact person</label><input name="contact_person" class="form-control" value="{{ old('contact_person', $supplier->contact_person) }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $supplier->phone) }}"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $supplier->email) }}"></div>
                    <div class="col-12 mb-3"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $supplier->address) }}</textarea></div>
                    <div class="col-12 mb-3"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-control" placeholder="Bank details, delivery days...">{{ old('notes', $supplier->notes) }}</textarea></div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $supplier->is_active))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
                <button class="btn btn-primary">Save supplier</button>
                <a href="{{ route('admin.suppliers.index') }}" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
@endsection
