<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ApiAuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        $device = $validated['device_name'] ?? 'android-app';
        $token = $user->createToken($device)->plainTextToken;
        $setting = Setting::first();

        return response()->json([
            'success' => true,
            'token'   => $token,
            'user'    => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role'          => $user->role,
                'permissions'   => $user->role === 'admin'
                    ? array_keys(User::AVAILABLE_PERMISSIONS)
                    : ($user->permissions ?? []),
                'pharmacy_name' => $setting->pharmacy_name ?? 'Apotek Maranatha',
                'avatar_url'    => $user->avatar_url,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        $setting = Setting::first();

        return response()->json([
            'success' => true,
            'user'    => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role'          => $user->role,
                'permissions'   => $user->role === 'admin'
                    ? array_keys(User::AVAILABLE_PERMISSIONS)
                    : ($user->permissions ?? []),
                'pharmacy_name' => $setting->pharmacy_name ?? 'Apotek Maranatha',
                'avatar_url'    => $user->avatar_url,
            ],
        ]);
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

        return response()->json([
            'success'    => true,
            'message'    => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $user->avatar_url,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar.',
        ]);
    }
}
