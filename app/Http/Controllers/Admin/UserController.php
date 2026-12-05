<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $users = User::orderByRaw("type = 'Super Admin' DESC")->orderBy('name')->paginate(20);

        return view('admin.users', compact('users'));
    }

    public function create()
    {
        return view('admin.create', ['user' => new User(['type' => 'Cashier', 'is_active' => true]), 'types' => User::TYPES]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'Staff login created.');
    }

    public function edit(User $user)
    {
        return view('admin.create', ['user' => $user, 'types' => User::TYPES]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->is(auth()->user()) && ($data['type'] !== 'Super Admin' || ! $data['is_active']) && $user->isSuperAdmin()) {
            return back()->with('error', 'You cannot remove your own owner access or switch off your own login.');
        }
        if (isset($data['image_path'])) {
            $this->deleteUpload($user->image_path);
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Staff login updated.');
    }

    public function destroy(User $user)
    {
        if ($user->isSuperAdmin() || $user->is(auth()->user())) {
            return back()->with('error', 'You cannot delete an owner account or your own account.');
        }
        // Keep the record for history (who made sales, purchases); just switch the login off.
        $user->update(['is_active' => false]);

        return back()->with('success', "{$user->name}'s login has been switched off.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => 'nullable|string|max:30',
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'type' => ['required', Rule::in(User::TYPES)],
            'permissions' => 'nullable|array',
            'permissions.*' => Rule::in(array_keys(User::MODULES)),
            'image_path' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048',
        ]);

        if (empty($data['password'])) {
            unset($data['password']); // hashed by the model cast when present
        }
        $data['is_active'] = $request->boolean('is_active');
        // Super Admin always has everything; others get exactly the ticked areas.
        $data['permissions'] = $data['type'] === 'Super Admin' ? null : array_values($data['permissions'] ?? []);

        if ($request->hasFile('image_path')) {
            $data['image_path'] = $this->storeUpload($request->file('image_path'), 'users');
        } else {
            unset($data['image_path']);
        }

        return $data;
    }
}
