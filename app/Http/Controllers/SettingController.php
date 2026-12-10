<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index', ['settings' => config('wagent')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'open_hours' => ['nullable', 'string', 'max:100'],
            'owner_phone' => ['nullable', 'regex:/^62[0-9]{8,13}$/'],
            'payment_info' => ['required', 'string', 'max:255'],
            'shipping_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_days_ahead' => ['required', 'integer', 'min:0', 'max:14'],
        ], [
            'owner_phone.regex' => 'Nomor WhatsApp pemilik harus diawali 62, contoh 6281234567890.',
        ]);

        Setting::putMany($data);

        return back()->with('success', 'Pengaturan toko tersimpan. Agen langsung memakai pengaturan baru.');
    }
}