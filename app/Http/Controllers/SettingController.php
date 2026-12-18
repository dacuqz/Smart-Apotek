<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $setting = Setting::firstOrCreate([], [
            'pharmacy_name'      => 'Apotek',
            'primary_color'      => '#0f766e',
            'theme_template'     => 'emerald_dark',
            'receipt_paper_size' => 'thermal_58',
            'currency_symbol'    => 'Rp',
        ]);
        $users = User::orderBy('id', 'asc')->get();$availablePermissions = User::AVAILABLE_PERMISSIONS;

        return view('settings.edit', compact('setting', 'users', 'availablePermissions'));
    }

    public function update(Request $request)
    {
        $validated =$request->validate([
            'pharmacy_name'      => 'required|string|max:255',
            'address'            => 'nullable|string|max:500',
            'phone'              => 'nullable|string|max:50',
            'primary_color'      => 'nullable|string|max:20',
            'theme_template'     => 'required|in:emerald_dark,clinical_light,royal_navy',
            'receipt_paper_size' => 'required|in:thermal_58,thermal_76,thermal_80,a5',
            'currency_symbol'    => 'nullable|string|max:10',
        ]);

        $setting = Setting::firstOrCreate([]);
        $setting->update($validated);

        return back()->with('success', 'Pengaturan profil apotek, template, & ukuran kertas nota berhasil disimpan.');
    }

    public function uploadLogo(Request $request)
    {
        if (strtolower($request->user()->role ?? '') !== 'admin') {
            abort(403, 'Hanya admin yang dapat mengunggah logo apotek.');
        }

        $request->validate([
            'logo' => 'required|image|max:2048',
        ]);

        $request->file('logo')->storeAs('branding', 'logo.png', 'public');

        return back()->with('success', 'Logo apotek berhasil diperbarui.');
    }
}
