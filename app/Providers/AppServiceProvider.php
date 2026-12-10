<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pengaturan toko dari dashboard menimpa nilai bawaan di config/wagent.php
        try {
            if (Schema::hasTable('settings')) {
                foreach (Setting::allAsArray() as $key => $value) {
                    if ($value !== null && $value !== '') {
                        config(["wagent.{$key}" => $value]);
                    }
                }
            }
        } catch (\Throwable) {
            // Database belum siap (misalnya saat migrate pertama kali): pakai nilai bawaan
        }
    }
}