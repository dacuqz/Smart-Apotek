<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (Schema::hasTable('settings')) {
            $setting = Setting::first() ?? new Setting([
                'pharmacy_name'   => 'Apotek Sehat Mandiri',
                'address'         => 'Jl. Contoh Alamat Apotek No. 1',
                'phone'           => '0812-0000-0000',
                'primary_color'   => '#0f766e',
                'currency_symbol' => 'Rp',
            ]);
            View::share('appSetting', $setting);
        }
    }
}
