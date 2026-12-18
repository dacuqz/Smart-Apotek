<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials =$request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {$request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();$request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function storeUser(Request $request)
    {
        $allowedKeys = array_keys(User::AVAILABLE_PERMISSIONS);

        $validated =$request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email',
            'password'      => 'required|string|min:6',
            'role'          => 'required|in:admin,apoteker,kasir,staff',
            'permissions'   => 'nullable|array',
            'permissions.*' => [Rule::in($allowedKeys)],
        ]);

        $permissions =$validated['role'] === 'admin'
            ? $allowedKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'password'    => $validated['password'],
            'role'        => $validated['role'],
            'permissions' => $permissions,
        ]);

        return back()->with('success', 'Akun baru beserta daftar privileges berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User$user)
    {
        $allowedKeys = array_keys(User::AVAILABLE_PERMISSIONS);

        $validated =$request->validate([
            'name'          => 'required|string|max:255',
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'      => 'nullable|string|min:6',
            'role'          => 'required|in:admin,apoteker,kasir,staff',
            'permissions'   => 'nullable|array',
            'permissions.*' => [Rule::in($allowedKeys)],
        ]);

        if ($user->id === Auth::id() &&$validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Admin milik sendiri.');
        }

        $permissions =$validated['role'] === 'admin'
            ? $allowedKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        $data = [
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'role'        => $validated['role'],
            'permissions' => $permissions,
        ];

        if (!empty($validated['password'])) {
            $data['password'] =$validated['password'];
        }

        $user->update($data);

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();
        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|max:2048',
        ]);

        $user = $request->user();

        if ($user->avatar_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }
}
