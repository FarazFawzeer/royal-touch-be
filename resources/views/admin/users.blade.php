@extends('layouts.vertical', ['subtitle' => 'Staff logins'])

@section('content')
    @include('partials.page-header', ['title' => 'Staff logins', 'subtitle' => 'Each person sees only the areas you give them',
        'actions' => '<a href="'.route('admin.users.create').'" class="btn btn-primary">Add staff login</a>'])

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Email / phone</th><th>Role</th><th>Can open</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="{{ $user->is_active ? '' : 'text-muted' }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ image_url($user->image_path, 'images/users/avatar-6.jpg') }}" class="avatar-sm rounded-circle" style="object-fit:cover" alt="">
                                    <span class="fw-medium">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td>{{ $user->email }}<br><small class="text-muted">{{ $user->phone }}</small></td>
                            <td>{{ $user->type }}</td>
                            <td style="max-width:320px"><small>{{ $user->isSuperAdmin() ? 'Everything' : (collect($user->modules())->map(fn ($m) => ucfirst($m))->implode(', ') ?: 'Nothing yet') }}</small></td>
                            <td>{!! $user->is_active ? '<span class="badge bg-success-subtle text-success">Active</span>' : '<span class="badge bg-secondary">Switched off</span>' !!}</td>
                            <td class="text-end rt-actions" onclick="event.stopPropagation()">
                                @include('partials.act', ['do' => 'edit', 'href' => route('admin.users.edit', $user)])
                                @if ($user->is_active && ! $user->isSuperAdmin() && ! $user->is(auth()->user()))
                                    @include('partials.act', ['do' => 'off', 'action' => route('admin.users.destroy', $user), 'method' => 'DELETE', 'confirm' => "Switch off {$user->name}'s login? They will not be able to sign in."])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $users->links() }}</div>
    </div>
@endsection
