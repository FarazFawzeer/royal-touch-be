<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Http\Controllers\Concerns\HandlesUploads;

class ProfileController extends Controller
{
    use HandlesUploads;

    public function edit()
    {
        $user = Auth::user(); // logged-in user
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::min(8), 'confirmed'],
            'image_path' => $this->imageRule(),
        ]);

        // Changing how you sign in needs your current password, so an unlocked screen isn't enough.
        $changingLogin = ! empty($validated['password']) || strcasecmp($validated['email'], $user->email) !== 0;
        if ($changingLogin) {
            $request->validate(['current_password' => 'required|current_password'], [
                'current_password.required' => 'Enter your current password to change your email or password.',
                'current_password.current_password' => 'Your current password is not correct.',
            ]);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if ($request->hasFile('image_path')) {
            $this->deleteUpload($user->image_path);
            $user->image_path = $this->storeUpload($request->file('image_path'), 'users');
        }

        $user->save();

        if ($changingLogin) {
            // Sign out this account everywhere else.
            Auth::logoutOtherDevices($validated['password'] ?? $request->input('current_password'));
        }

        return redirect()->route('admin.profile.edit')->with('success', 'Profile updated successfully!');
    }
}
