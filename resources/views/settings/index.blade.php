@extends('layouts.app')

@section('title', 'Pengaturan')

@php
    $input = 'w-full rounded-xl border border-garis bg-krem px-4 py-2.5 text-sm text-kayu-tua placeholder:text-kayu-muda/60 focus:border-kunyit focus:outline-none focus:ring-2 focus:ring-kunyit/40';
    $label = 'mb-1.5 block text-sm font-semibold text-kayu-tua';
    $hint = 'mt-1 text-xs text-kayu-muda';
    $checked = fn ($key) => $errors->any() ? (bool) old($key) : (bool) $settings[$key];
@endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold">Pengaturan toko</h1>
        <p class="mt-1 max-w-2xl text-sm text-kayu-muda">
            Data di halaman ini dipakai agen saat membalas pembeli: nama toko, jam buka, ongkos kirim, dan cara pembayaran.
        </p>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Profil toko --}}
        <section class="rounded-3xl border border-garis bg-white p-6">
            <h2 class="text-xl font-semibold">Profil toko</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="store_name" class="{{ $label }}">Nama toko</label>
                    <input id="store_name" name="store_name" type="text" class="{{ $input }}"
                           value="{{ old('store_name', $settings['store_name']) }}">
                    @error('store_name') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="open_hours" class="{{ $label }}">Jam buka</label>
                    <input id="open_hours" name="open_hours" type="text" class="{{ $input }}"
                           value="{{ old('open_hours', $settings['open_hours']) }}" placeholder="Setiap hari, 08.00 - 20.00">
                    @error('open_hours') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="store_address" class="{{ $label }}">Alamat</label>
                    <input id="store_address" name="store_address" type="text" class="{{ $input }}"
                           value="{{ old('store_address', $settings['store_address']) }}">
                    @error('store_address') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="owner_phone" class="{{ $label }}">Nomor WhatsApp pemilik</label>
                    <input id="owner_phone" name="owner_phone" type="text" inputmode="numeric" class="{{ $input }}"
                           value="{{ old('owner_phone', $settings['owner_phone']) }}" placeholder="6281234567890">
                    <p class="{{ $hint }}">Diawali 62. Nomor ini akan menerima pemberitahuan pesanan baru.</p>
                    @error('owner_phone') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Pesanan dan pengiriman --}}
        <section class="rounded-3xl border border-garis bg-white p-6">
            <h2 class="text-xl font-semibold">Pesanan dan pengiriman</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="shipping_fee" class="{{ $label }}">Ongkos kirim (Rp)</label>
                    <input id="shipping_fee" name="shipping_fee" type="number" min="0" step="500" class="{{ $input }}"
                           value="{{ old('shipping_fee', $settings['shipping_fee']) }}">
                    <p class="{{ $hint }}">Isi 0 bila gratis ongkir.</p>
                    @error('shipping_fee') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="min_days_ahead" class="{{ $label }}">Pesan paling lambat (hari sebelumnya)</label>
                    <input id="min_days_ahead" name="min_days_ahead" type="number" min="0" max="30" class="{{ $input }}"
                           value="{{ old('min_days_ahead', $settings['min_days_ahead']) }}">
                    <p class="{{ $hint }}">Contoh: 1 berarti pesanan untuk besok harus masuk hari ini.</p>
                    @error('min_days_ahead') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Metode pembayaran --}}
        <section class="rounded-3xl border border-garis bg-white p-6">
            <h2 class="text-xl font-semibold">Metode pembayaran</h2>
            <p class="mt-1 text-sm text-kayu-muda">Centang yang kamu terima. Agen hanya menawarkan metode yang aktif.</p>
            @error('pay_transfer') <p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p> @enderror

            <div class="mt-4 grid gap-4 lg:grid-cols-2">
                {{-- Transfer bank --}}
                <div class="rounded-2xl border border-garis bg-krem p-5">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" name="pay_transfer" value="1" class="h-5 w-5 rounded accent-daun"
                               @checked($checked('pay_transfer'))>
                        <span class="font-display text-lg font-semibold">Transfer bank</span>
                    </label>
                    <label for="bank_info" class="sr-only">Info rekening</label>
                    <input id="bank_info" name="bank_info" type="text" class="{{ $input }} mt-3 bg-white"
                           value="{{ old('bank_info', $settings['bank_info']) }}" placeholder="BCA 1234567890 a.n. Mama Rina">
                    @error('bank_info') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                {{-- E-wallet --}}
                <div class="rounded-2xl border border-garis bg-krem p-5">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" name="pay_ewallet" value="1" class="h-5 w-5 rounded accent-daun"
                               @checked($checked('pay_ewallet'))>
                        <span class="font-display text-lg font-semibold">E-wallet</span>
                    </label>
                    <label for="ewallet_info" class="sr-only">Info e-wallet</label>
                    <input id="ewallet_info" name="ewallet_info" type="text" class="{{ $input }} mt-3 bg-white"
                           value="{{ old('ewallet_info', $settings['ewallet_info']) }}" placeholder="DANA / GoPay 081234567890 a.n. Mama Rina">
                    @error('ewallet_info') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                {{-- QRIS --}}
                <div class="rounded-2xl border border-garis bg-krem p-5">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" name="pay_qris" value="1" class="h-5 w-5 rounded accent-daun"
                               @checked($checked('pay_qris'))>
                        <span class="font-display text-lg font-semibold">QRIS</span>
                    </label>

                    @if ($qrisUrl)
                        <div class="mt-3 flex items-start gap-4">
                            <img src="{{ $qrisUrl }}" alt="Gambar QRIS toko" class="h-32 w-32 rounded-xl border border-garis bg-white object-contain p-1">
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-kayu">
                                <input type="checkbox" name="remove_qris" value="1" class="h-4 w-4 rounded accent-red-600">
                                Hapus gambar ini
                            </label>
                        </div>
                    @endif

                    <label for="qris_image" class="{{ $label }} mt-3">{{ $qrisUrl ? 'Ganti gambar QRIS' : 'Unggah gambar QRIS' }}</label>
                    <input id="qris_image" name="qris_image" type="file" accept="image/png,image/jpeg,image/webp"
                           class="block w-full text-sm text-kayu file:mr-3 file:rounded-lg file:border-0 file:bg-kayu-tua file:px-4 file:py-2 file:text-sm file:font-semibold file:text-krem hover:file:bg-kayu">
                    <p class="{{ $hint }}">JPG, PNG, atau WEBP, maksimal 2 MB.</p>
                    @error('qris_image') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
                </div>

                {{-- Bayar di tempat --}}
                <div class="rounded-2xl border border-garis bg-krem p-5">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" name="pay_cod" value="1" class="h-5 w-5 rounded accent-daun"
                               @checked($checked('pay_cod'))>
                        <span class="font-display text-lg font-semibold">Bayar di tempat</span>
                    </label>
                    <p class="mt-3 text-sm text-kayu-muda">
                        Pembeli membayar tunai saat pesanan diantar atau diambil. Kamu menandai pesanan lunas setelah menerima uang.
                    </p>
                </div>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="rounded-2xl bg-daun px-8 py-3.5 text-base font-bold text-white hover:bg-daun-tua">
                Simpan pengaturan
            </button>
        </div>
    </form>
@endsection