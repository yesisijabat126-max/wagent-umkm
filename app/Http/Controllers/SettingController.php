<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'store_name' => config('wagent.store_name'),
            'store_address' => config('wagent.store_address'),
            'open_hours' => config('wagent.open_hours'),
            'owner_phone' => config('wagent.owner_phone'),
            'shipping_fee' => (int) config('wagent.shipping_fee'),
            'min_days_ahead' => (int) config('wagent.min_days_ahead'),
            'pay_transfer' => PaymentMethods::enabled('transfer'),
            'bank_info' => config('wagent.bank_info'),
            'pay_ewallet' => PaymentMethods::enabled('ewallet'),
            'ewallet_info' => config('wagent.ewallet_info'),
            'pay_qris' => PaymentMethods::enabled('qris'),
            'pay_cod' => PaymentMethods::enabled('cod'),
        ];

        $qrisUrl = PaymentMethods::qrisUrl();

        return view('settings.index', compact('settings', 'qrisUrl'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['required', 'string', 'max:255'],
            'open_hours' => ['required', 'string', 'max:100'],
            'owner_phone' => ['nullable', 'regex:/^62[0-9]{8,13}$/'],
            'shipping_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_days_ahead' => ['required', 'integer', 'min:0', 'max:30'],
            'bank_info' => ['nullable', 'string', 'max:255', 'required_if:pay_transfer,1'],
            'ewallet_info' => ['nullable', 'string', 'max:255', 'required_if:pay_ewallet,1'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'store_name.required' => 'Nama toko wajib diisi.',
            'store_address.required' => 'Alamat toko wajib diisi.',
            'open_hours.required' => 'Jam buka wajib diisi.',
            'owner_phone.regex' => 'Nomor WhatsApp pemilik harus diawali 62, contoh 6281234567890.',
            'shipping_fee.required' => 'Ongkos kirim wajib diisi. Isi 0 bila gratis.',
            'min_days_ahead.required' => 'Batas pemesanan wajib diisi.',
            'bank_info.required_if' => 'Isi nomor rekening bila transfer bank diaktifkan.',
            'ewallet_info.required_if' => 'Isi nomor e-wallet bila e-wallet diaktifkan.',
            'qris_image.image' => 'File QRIS harus berupa gambar.',
            'qris_image.mimes' => 'Gambar QRIS harus berformat JPG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $payTransfer = $request->boolean('pay_transfer');
        $payEwallet = $request->boolean('pay_ewallet');
        $payQris = $request->boolean('pay_qris');
        $payCod = $request->boolean('pay_cod');

        if (! $payTransfer && ! $payEwallet && ! $payQris && ! $payCod) {
            return back()
                ->withErrors(['pay_transfer' => 'Aktifkan minimal satu metode pembayaran.'])
                ->withInput();
        }

        // Gambar QRIS: ganti, hapus, atau biarkan
        $qrisPath = (string) config('wagent.qris_image');

        if ($request->boolean('remove_qris') && $qrisPath !== '') {
            Storage::disk('public')->delete($qrisPath);
            $qrisPath = '';
        }

        if ($request->hasFile('qris_image')) {
            if ($qrisPath !== '') {
                Storage::disk('public')->delete($qrisPath);
            }

            $qrisPath = $request->file('qris_image')->store('settings', 'public');
        }

        if ($payQris && $qrisPath === '') {
            return back()
                ->withErrors(['qris_image' => 'Unggah gambar QRIS bila QRIS diaktifkan.'])
                ->withInput();
        }

        Setting::putMany([
            'store_name' => $data['store_name'],
            'store_address' => $data['store_address'],
            'open_hours' => $data['open_hours'],
            'owner_phone' => $data['owner_phone'] ?? '',
            'shipping_fee' => (string) $data['shipping_fee'],
            'min_days_ahead' => (string) $data['min_days_ahead'],
            'pay_transfer' => $payTransfer ? '1' : '0',
            'bank_info' => $data['bank_info'] ?? '',
            'pay_ewallet' => $payEwallet ? '1' : '0',
            'ewallet_info' => $data['ewallet_info'] ?? '',
            'pay_qris' => $payQris ? '1' : '0',
            'qris_image' => $qrisPath,
            'pay_cod' => $payCod ? '1' : '0',
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan toko disimpan.');
    }
}