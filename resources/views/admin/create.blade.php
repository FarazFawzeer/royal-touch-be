@extends('layouts.vertical', ['subtitle' => $user->exists ? 'Edit staff login' : 'Add staff login'])

@php($ticked = old('permissions', $user->exists ? $user->modules() : (\App\Models\User::ROLE_DEFAULTS[$user->type] ?? [])))

@section('content')
    @include('partials.page-header', ['title' => $user->exists ? 'Edit '.$user->name : 'Add staff login'])

    <form method="POST" enctype="multipart/form-data" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="row">
            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Login details</h5></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Full name *</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                            <div class="col-12 mb-3"><label class="form-label">Email (used to log in) *</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Password {{ $user->exists ? '' : '*' }}</label><input type="password" name="password" class="form-control" autocomplete="new-password" {{ $user->exists ? '' : 'required' }} placeholder="{{ $user->exists ? 'Leave empty to keep' : 'At least 8 characters' }}"></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Repeat password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
                            <div class="col-12 mb-3"><label class="form-label">Photo</label><input type="file" name="image_path" class="form-control" accept="image/*"></div>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $user->is_active))>
                            <label class="form-check-label" for="is_active">Login is active</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Role &amp; access</h5></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Role *</label>
                            <select name="type" id="type" class="form-select" required>
                                @foreach ($types as $type)<option value="{{ $type }}" @selected(old('type', $user->type) === $type)>{{ $type }}</option>@endforeach
                            </select>
                            <small class="text-muted">Choosing a role ticks its usual areas. You can change the ticks.</small>
                        </div>
                        <div id="ownerNote" class="alert alert-info py-2 small">Super Admin (owner) can open everything, including staff logins and settings.</div>
                        <div id="modules">
                            @foreach (\App\Models\User::MODULES as $key => $label)
                                <div class="form-check mb-1">
                                    <input class="form-check-input module" type="checkbox" name="permissions[]" value="{{ $key }}" id="m_{{ $key }}" @checked(in_array($key, $ticked))>
                                    <label class="form-check-label" for="m_{{ $key }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100">{{ $user->exists ? 'Save changes' : 'Create login' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light w-100 mt-2">Cancel</a>
            </div>
        </div>
    </form>
@endsection

@section('scripts')
<script>
(function () {
    const defaults = @json(\App\Models\User::ROLE_DEFAULTS);
    const sel = document.getElementById('type');
    let first = true;
    function apply() {
        const owner = sel.value === 'Super Admin';
        document.getElementById('ownerNote').style.display = owner ? '' : 'none';
        document.querySelectorAll('.module').forEach(cb => {
            cb.disabled = owner;
            if (owner) cb.checked = true;
            else if (!first) cb.checked = (defaults[sel.value] || []).includes(cb.value);
        });
        first = false;
    }
    sel.addEventListener('change', apply);
    apply();
})();
</script>
@endsection
