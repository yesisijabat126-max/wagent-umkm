<?php

namespace App\Providers;

use App\Models\Setting;
use Carbon\Carbon;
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
        Carbon::setLocale('id');

        $this->loadStoreSettings();
    }

    /**
     * Memuat isian halaman Pengaturan ke config('wagent.*').
     */
    private function loadStoreSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $settings = Setting::allAsArray();
        } catch (\Throwable $e) {
            return;
        }

        // Data lama: info rekening dulu disimpan dengan nama payment_info
        if (! array_key_exists('bank_info', $settings) && array_key_exists('payment_info', $settings)) {
            $settings['bank_info'] = $settings['payment_info'];
        }

        unset($settings['payment_info']);

        foreach ($settings as $key => $value) {
            config(["wagent.{$key}" => $value]);
        }

        config(['wagent.payment_info' => config('wagent.bank_info')]);
    }
}