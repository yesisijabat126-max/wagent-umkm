<?php

namespace App\Support;

/**
 * Daftar status pesanan beserta label dan warna badge untuk tampilan.
 */
class OrderStatus
{
    public const LABELS = [
        'menunggu_persetujuan' => 'Menunggu konfirmasi',
        'menunggu_pembayaran' => 'Menunggu pembayaran',
        'menunggu_verifikasi' => 'Verifikasi pembayaran',
        'lunas' => 'Lunas',
        'diproduksi' => 'Diproduksi',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const COLORS = [
        'menunggu_persetujuan' => 'bg-yellow-100 text-yellow-800',
        'menunggu_pembayaran' => 'bg-blue-100 text-blue-800',
        'menunggu_verifikasi' => 'bg-orange-100 text-orange-800',
        'lunas' => 'bg-green-100 text-green-800',
        'diproduksi' => 'bg-purple-100 text-purple-800',
        'selesai' => 'bg-gray-200 text-gray-800',
        'ditolak' => 'bg-red-100 text-red-800',
        'dibatalkan' => 'bg-red-100 text-red-800',
    ];

    /** Perubahan status yang boleh dilakukan pemilik secara manual. */
    public const NEXT = [
        'lunas' => ['diproduksi', 'Mulai produksi'],
        'diproduksi' => ['selesai', 'Tandai selesai'],
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function color(string $status): string
    {
        return self::COLORS[$status] ?? 'bg-gray-100 text-gray-700';
    }
}