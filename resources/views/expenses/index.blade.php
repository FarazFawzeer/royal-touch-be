@extends('layouts.vertical', ['subtitle' => 'Expenses'])

@section('content')
    @include('partials.page-header', ['title' => 'Expenses', 'subtitle' => 'Daily business costs: rent, salaries, delivery, packaging, ads…'])

    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">{{ $editing ? 'Edit expense' : 'Record expense' }}</h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.expenses.update', $editing) : route('admin.expenses.store') }}">
                        @csrf
                        @if ($editing) @method('PUT') @endif
                        <div class="row g-2">
                            <div class="col-6 mb-2"><label class="form-label">Date *</label><input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', $editing?->expense_date?->toDateString() ?? today()->toDateString()) }}" required></div>
                            <div class="col-6 mb-2"><label class="form-label">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount', $editing?->amount) }}" required></div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Category *</label>
                            <select name="expense_category_id" class="form-select" required>
                                <option value="">Choose</option>
                                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('expense_category_id', $editing?->expense_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Paid by</label>
                            <select name="payment_method" class="form-select">@foreach ($methods as $k => $l)<option value="{{ $k }}" @selected(old('payment_method', $editing?->payment_method) === $k)>{{ $l }}</option>@endforeach</select>
                        </div>
                        <div class="mb-2"><label class="form-label">Description</label><input name="description" class="form-control" maxlength="255" value="{{ old('description', $editing?->description) }}"></div>
                        <div class="mb-3"><label class="form-label">Receipt / bill photo</label><input type="file" name="receipt" class="form-control" accept="image/*,application/pdf"></div>
                        <button class="btn btn-primary w-100">{{ $editing ? 'Save changes' : 'Save expense' }}</button>
                        @if ($editing)<a href="{{ route('admin.expenses.index') }}" class="btn btn-light w-100 mt-2">Cancel</a>@endif
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Categories</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.expense-categories.store') }}" class="d-flex gap-2 mb-3">
                        @csrf <input name="name" class="form-control" placeholder="New category" required><button class="btn btn-light">Add</button>
                    </form>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($categories as $c)
                            <form method="POST" action="{{ route('admin.expense-categories.destroy', $c) }}" data-confirm="Delete category {{ $c->name }}?">
                                @csrf @method('DELETE')
                                <span class="badge bg-light text-dark border">{{ $c->name }} <button class="btn btn-link btn-sm p-0 ms-1 text-danger" style="font-size:10px">✕</button></span>
                            </form>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <form class="row g-2">
                        <div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ $from }}"></div>
                        <div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ $to }}"></div>
                        <div class="col-md-3"><select name="category" class="form-select"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
                    </form>
                </div>
                <div class="card-body border-bottom">
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <div><small class="text-muted d-block">Total for period</small><span class="fs-4 fw-bold">{{ money($total) }}</span></div>
                        @foreach ($byCategory as $row)
                            <div class="border-start ps-3"><small class="text-muted d-block">{{ $row->category?->name }}</small><span class="fw-medium">{{ money($row->total) }}</span></div>
                        @endforeach
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Category</th><th>Description</th><th>Paid by</th><th class="num">Amount</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($expenses as $e)
                                <tr>
                                    <td class="text-nowrap">{{ $e->expense_date->format('d M Y') }}</td>
                                    <td>{{ $e->category?->name }}</td>
                                    <td>{{ $e->description }} @if ($e->receipt)<a href="{{ asset($e->receipt) }}" target="_blank" class="ms-1" title="Receipt">📎</a>@endif
                                        <br><small class="text-muted">{{ $e->creator?->name }}</small></td>
                                    <td>{{ $methods[$e->payment_method] ?? $e->payment_method }}</td>
                                    <td class="num fw-medium">{{ money($e->amount) }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.expenses.index', array_merge(request()->query(), ['edit' => $e->id])) }}" class="btn btn-sm btn-light">Edit</a>
                                        <form method="POST" action="{{ route('admin.expenses.destroy', $e) }}" class="d-inline" data-confirm="Delete this expense?">@csrf @method('DELETE')<button class="btn btn-sm btn-soft-danger">✕</button></form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No expenses in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">{{ $expenses->links() }}</div>
            </div>
        </div>
    </div>
@endsection
