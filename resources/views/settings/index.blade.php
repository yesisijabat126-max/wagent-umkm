@extends('layouts.app')

@section('title', 'Pengaturan Toko')

@section('content')
    <h1 class="text-2xl font-bold mb-1">⚙️ Pengaturan Toko</h1>
    <p class="text-gray-500 mb-6">Data ini dipakai agen AI saat melayani pembeli dan dalam pesan otomatis ke pembeli.</p>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">
            <p class="font-semibold mb-1">Periksa lagi isian berikut:</p>
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6 max-w-2xl">
        @csrf
        @method('PUT')

        {{-- Profil toko --}}
        <div class="bg-white rounded-xl border p-6 space-y-4">
            <h2 class="font-bold">🏪 Profil Toko</h2>
            <div>
                <label class="block text-sm font-semibold mb-1">Nama toko</label>
                <input type="text" name="store_name" required value="{{ old('store_name', $settings['store_name']) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Alamat toko</label>
                <input type="text" name="store_address" value="{{ old('store_address', $settings['store_address']) }}"
                       placeholder="Contoh: Jl. Sisingamangaraja No. 5, Laguboti"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Diberikan agen kepada pembeli yang memilih ambil sendiri.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Jam buka</label>
                <input type="text" name="open_hours" value="{{ old('open_hours', $settings['open_hours']) }}"
                       placeholder="Contoh: Senin - Sabtu, 08.00 - 20.00 WIB"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Nomor WhatsApp pemilik</label>
                <input type="text" name="owner_phone" value="{{ old('owner_phone', $settings['owner_phone']) }}"
                       placeholder="6281234567890"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Nanti dipakai untuk mengirim notifikasi persetujuan lewat WhatsApp. Awali dengan 62.</p>
            </div>
        </div>

        {{-- Pembayaran & pengiriman --}}
        <div class="bg-white rounded-xl border p-6 space-y-4">
            <h2 class="font-bold">💰 Pembayaran & Pengiriman</h2>
            <div>
                <label class="block text-sm font-semibold mb-1">Instruksi pembayaran</label>
                <input type="text" name="payment_info" required value="{{ old('payment_info', $settings['payment_info']) }}"
                       placeholder="Contoh: Transfer BCA 1234567890 a.n. Rina"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Dikirim otomatis ke pembeli setelah pesanan disetujui.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Ongkir antar (Rp)</label>
                <input type="number" name="shipping_fee" min="0" step="500" required value="{{ old('shipping_fee', $settings['shipping_fee']) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">Isi 0 kalau gratis ongkir.</p>
            </div>
        </div>

        {{-- Aturan pesanan --}}
        <div class="bg-white rounded-xl border p-6 space-y-4">
            <h2 class="font-bold">📋 Aturan Pesanan</h2>
            <div>
                <label class="block text-sm font-semibold mb-1">Pesanan minimal berapa hari sebelumnya</label>
                <select name="min_days_ahead" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    @foreach ([0 => 'Boleh untuk hari ini', 1 => 'H-1 (minimal untuk besok)', 2 => 'H-2', 3 => 'H-3', 7 => 'H-7 (seminggu sebelumnya)'] as $value => $label)
                        <option value="{{ $value }}" @selected((int) old('min_days_ahead', $settings['min_days_ahead']) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <button class="bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg px-6 py-2">Simpan Pengaturan</button>
    </form>
@endsection