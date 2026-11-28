<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Setting::firstOrCreate(
            ['id' => 1],
            [
                'pharmacy_name'   => 'Apotek Sehat Mandiri',
                'address'         => 'Jl. Contoh Alamat Apotek No. 1',
                'phone'           => '0812-0000-0000',
                'primary_color'   => '#0f766e',
                'currency_symbol' => 'Rp',
            ]
        );

        Patient::firstOrCreate(
            ['name' => 'Pasien Umum'],
            [
                'address'  => '-',
                'phone_wa' => '-',
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Pemilik Apotek',
                'role'     => 'admin',
                'email'    => 'admin@apotek.local',
                'password' => Hash::make('admin123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name'     => 'Staf Kasir',
                'role'     => 'kasir',
                'email'    => 'kasir@apotek.local',
                'password' => Hash::make('kasir123'),
            ]
        );
    }
}
