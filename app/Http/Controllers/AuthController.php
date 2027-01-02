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
        $validated = $request->validate([
            'username' => 'required|string|max:60',
            'password' => 'required|string',
        ]);

        $credentials = [
            'username' => trim($validated['username']),
            'password' => $validated['password'],
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();
            if ($user) {
                $user->forceFill(['web_session_id' => $request->session()->getId()])->save();
            }
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'username' => 'Username atau kata sandi tidak sesuai.',
        ])->onlyInput('username');
    }

    public function recoverPassword(Request $request)
    {
        $validated = $request->validate([
            'recovery_username' => 'required|string|max:60',
            'recovery_email'    => 'required|email|max:255',
            'new_password'      => 'required|string|min:6|confirmed',
        ], [
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = User::where('username', trim($validated['recovery_username']))
            ->whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['recovery_email']))])
            ->first();

        if (!$user) {
            return back()
                ->with('recovery_error', 'Username dan Email Recovery tidak cocok, atau email recovery belum didaftarkan di Setting & Akun.')
                ->withInput($request->only('recovery_username', 'recovery_email'));
        }

        $user->update(['password' => $validated['new_password']]);

        return redirect()->route('login')
            ->with('success', "Password untuk akun {$user->username} berhasil direset. Silakan login dengan password baru.");
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->web_session_id === $request->session()->getId()) {
            $user->forceFill(['web_session_id' => null])->save();
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function updateRecoveryEmail(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('clear_email')) {
            $user->update(['email' => null]);
            return back()->with('success', 'Email recovery berhasil dihapus dari akun Anda.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'email.unique' => 'Email recovery tersebut sudah digunakan oleh akun lain.',
        ]);

        $user->update(['email' => strtolower(trim($validated['email']))]);

        return back()->with('success', 'Email recovery akun Anda berhasil disimpan.');
    }

    public function storeUser(Request $request)
    {
        $allowedKeys = array_keys(User::AVAILABLE_PERMISSIONS);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'username'      => 'required|string|alpha_dash|min:3|max:60|unique:users,username',
            'email'         => 'nullable|email|max:255|unique:users,email',
            'password'      => 'required|string|min:6',
            'role'          => 'required|in:admin,apoteker,kasir,staff',
            'permissions'   => 'nullable|array',
            'permissions.*' => [Rule::in($allowedKeys)],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique'     => 'Username sudah digunakan oleh akun lain.',
        ]);

        $permissions = $validated['role'] === 'admin'
            ? $allowedKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        User::create([
            'name'        => $validated['name'],
            'username'    => strtolower(trim($validated['username'])),
            'email'       => !empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'password'    => $validated['password'],
            'role'        => $validated['role'],
            'permissions' => $permissions,
        ]);

        return back()->with('success', 'Akun baru beserta daftar privileges berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        $allowedKeys = array_keys(User::AVAILABLE_PERMISSIONS);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'username'      => ['required', 'string', 'alpha_dash', 'min:3', 'max:60', Rule::unique('users', 'username')->ignore($user->id)],
            'email'         => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'      => 'nullable|string|min:6',
            'role'          => 'required|in:admin,apoteker,kasir,staff',
            'permissions'   => 'nullable|array',
            'permissions.*' => [Rule::in($allowedKeys)],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique'     => 'Username sudah digunakan oleh akun lain.',
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Admin milik sendiri.');
        }

        $permissions = $validated['role'] === 'admin'
            ? $allowedKeys
            : array_values(array_unique($validated['permissions'] ?? []));

        $data = [
            'name'        => $validated['name'],
            'username'    => strtolower(trim($validated['username'])),
            'email'       => !empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'role'        => $validated['role'],
            'permissions' => $permissions,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = $validated['password'];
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
