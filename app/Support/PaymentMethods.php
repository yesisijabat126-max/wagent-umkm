<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PaymentMethods
{
    public const LABELS = [
        'transfer' => 'Transfer bank',
        'ewallet' => 'E-wallet',
        'qris' => 'QRIS',
        'cod' => 'Bayar di tempat',
    ];

    /**
     * Apakah metode ini dicentang di halaman Pengaturan.
     */
    public static function enabled(string $method): bool
    {
        return filter_var(config("wagent.pay_{$method}"), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Metode yang aktif dan datanya lengkap, urut sesuai LABELS.
     */
    public static function active(): array
    {
        $active = [];

        if (self::enabled('transfer') && filled(config('wagent.bank_info'))) {
            $active[] = 'transfer';
        }

        if (self::enabled('ewallet') && filled(config('wagent.ewallet_info'))) {
            $active[] = 'ewallet';
        }

        if (self::enabled('qris') && self::qrisUrl() !== null) {
            $active[] = 'qris';
        }

        if (self::enabled('cod')) {
            $active[] = 'cod';
        }

        return $active;
    }

    /**
     * Alamat gambar QRIS, atau null bila belum diunggah.
     */
    public static function qrisUrl(): ?string
    {
        $path = config('wagent.qris_image');

        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Teks pilihan pembayaran untuk dikirim ke pembeli.
     */
    public static function instructions(): string
    {
        $lines = [];

        foreach (self::active() as $method) {
            $lines[] = match ($method) {
                'transfer' => '- Transfer bank: ' . config('wagent.bank_info'),
                'ewallet' => '- E-wallet: ' . config('wagent.ewallet_info'),
                'qris' => '- QRIS (bisa dari aplikasi bank atau e-wallet apa pun): ' . self::qrisUrl(),
                'cod' => '- Bayar di tempat: tunai saat pesanan diantar atau diambil',
            };
        }

        if ($lines === []) {
            return 'Info pembayaran akan dikirim oleh pemilik toko.';
        }

        return "Pilihan pembayaran:\n" . implode("\n", $lines);
    }

    /**
     * Daftar singkat metode aktif, misalnya "Transfer bank, QRIS, Bayar di tempat".
     */
    public static function summary(): string
    {
        $names = array_map(fn ($method) => self::LABELS[$method], self::active());

        return $names === [] ? 'belum diatur' : implode(', ', $names);
    }
}