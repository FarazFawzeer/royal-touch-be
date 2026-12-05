@extends('layouts.vertical', ['subtitle' => 'Brands'])

@section('content')
    @include('partials.page-header', ['title' => 'Brands', 'subtitle' => 'Brands customers can browse by on the website'])

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">{{ $editing ? 'Edit brand' : 'Add brand' }}</h5></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data"
                        action="{{ $editing ? route('admin.brands.update', $editing) : route('admin.brands.store') }}">
                        @csrf
                        @if ($editing) @method('PUT') @endif
                        <div class="mb-3">
                            <label class="form-label">Brand name</label>
                            <input name="name" class="form-control" value="{{ old('name', $editing?->name) }}" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Logo <small class="text-muted">(optional)</small></label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $editing?->is_active ?? true))>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add brand' }}</button>
                        @if ($editing)
                            <a href="{{ route('admin.brands.index') }}" class="btn btn-light">Cancel</a>
                        @endif
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <form class="rt-filterbar" data-auto-filter>
                <label class="rt-search"><iconify-icon icon="solar:magnifer-linear"></iconify-icon><input type="search" name="q" class="form-control" placeholder="Search brands" value="{{ request('q') }}" autocomplete="off"></label>
            </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-centered mb-0">
                        <thead class="table-light"><tr><th>Brand</th><th class="num">Products</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($brands as $brand)
                                <tr>
                                    <td class="d-flex align-items-center gap-2">
                                        @if ($brand->logo)<img src="{{ image_url($brand->logo) }}" class="thumb" alt="" loading="lazy" decoding="async">@endif
                                        <span class="fw-medium">{{ $brand->name }}</span>
                                    </td>
                                    <td class="num"><a href="{{ route('admin.products.index', ['brand' => $brand->id]) }}">{{ $brand->products_count }}</a></td>
                                    <td>{!! $brand->is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary-subtle text-secondary">Hidden</span>' !!}</td>
                                    <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                        @include('partials.act', ['do' => 'edit', 'href' => route('admin.brands.index', ['edit' => $brand->id])])
                                        @include('partials.act', ['do' => 'delete', 'action' => route('admin.brands.destroy', $brand), 'method' => 'DELETE', 'confirm' => "Delete brand {$brand->name}?"])
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No brands yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">{{ $brands->links() }}</div>
            </div>
        </div>
    </div>
@endsection
