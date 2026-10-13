<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'admin']), 'profile' => false]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->fill(new User, $data, $request);
        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'profile' => false]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        $this->fill($user, $data, $request);
        return redirect()->route('admin.users.index')->with('success', 'User saved.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        Uploader::delete($user->avatar);
        $user->delete();
        return back()->with('success', 'User deleted.');
    }

    public function profile()
    {
        return view('admin.users.form', ['user' => Auth::user(), 'profile' => true]);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $data = $this->validated($request, $user, true);
        $this->fill($user, $data, $request, true);
        return back()->with('success', 'Profile updated.');
    }

    protected function validated(Request $request, ?User $user = null, bool $profile = false): array
    {
        return $request->validate([
            'name' => 'required|max:120',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user?->id)],
            'role' => $profile ? 'nullable' : 'required|in:admin,editor',
            'password' => [$user ? 'nullable' : 'required', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->letters()->mixedCase()->numbers()->symbols()],
            'current_password' => $profile ? 'nullable|required_with:password|current_password' : 'nullable',
            'avatar' => 'nullable|image|max:4096',
        ]);
    }

    protected function fill(User $user, array $data, Request $request, bool $profile = false): void
    {
        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! $profile) {
            $user->role = $data['role'];
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if ($request->hasFile('avatar')) {
            Uploader::delete($user->avatar);
            $user->avatar = Uploader::store($request->file('avatar'), 'users');
        }
        $user->save();
    }
}
