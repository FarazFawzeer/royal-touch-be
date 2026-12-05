@extends('layouts.vertical', ['subtitle' => 'Categories'])

@section('content')
    @include('partials.page-header', ['title' => 'Categories', 'subtitle' => 'e.g. Skin Care › Serums, Makeup › Lipstick'])

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">{{ $editing ? 'Edit category' : 'Add category' }}</h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data"
                        action="{{ $editing ? route('admin.categories.update', $editing) : route('admin.categories.store') }}">
                        @csrf
                        @if ($editing) @method('PUT') @endif
                        <div class="mb-3">
                            <label class="form-label">Category name</label>
                            <input name="name" class="form-control" value="{{ old('name', $editing?->name) }}" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Inside (parent category)</label>
                            <select name="parent_id" class="form-select">
                                <option value="">— Main category —</option>
                                @foreach ($parents as $p)
                                    @continue($editing && $p->id === $editing->id)
                                    <option value="{{ $p->id }}" @selected(old('parent_id', $editing?->parent_id) == $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Image <small class="text-muted">(optional, shown on website)</small></label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $editing?->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add category' }}</button>
                        @if ($editing)
                            <a href="{{ route('admin.categories.index') }}" class="btn btn-light">Cancel</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <form class="d-flex gap-2"><input name="q" class="form-control" placeholder="Search categories" value="{{ request('q') }}"><button class="btn btn-light">Search</button></form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Category</th><th class="num">Products</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($categories as $c)
                                <tr>
                                    <td>{!! $c->parent ? '<span class="text-muted">'.e($c->parent->name).' › </span>' : '' !!}<span class="fw-medium">{{ $c->name }}</span></td>
                                    <td class="num"><a href="{{ route('admin.products.index', ['category' => $c->id]) }}">{{ $c->products_count }}</a></td>
                                    <td>{!! $c->is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary">Hidden</span>' !!}</td>
                                    <td class="text-end table-sm-actions">
                                        <a href="{{ route('admin.categories.index', ['edit' => $c->id]) }}" class="btn btn-sm btn-light">Edit</a>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline" data-confirm="Delete category {{ $c->name }}?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-soft-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No categories yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">{{ $categories->links() }}</div>
            </div>
        </div>
    </div>
@endsection
