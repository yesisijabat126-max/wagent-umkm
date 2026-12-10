<?php

// Pengaturan bawaan toko WAgent UMKM.
// Nilai di sini dipakai kalau pemilik belum mengisinya di halaman Pengaturan.
return [

    // Nama toko yang dipakai agen dan pesan ke pembeli
    'store_name' => env('WAGENT_STORE_NAME', 'Dapur Mama Rina'),

    // Alamat toko untuk pembeli yang ambil sendiri
    'store_address' => env('WAGENT_STORE_ADDRESS', 'Laguboti, Toba'),

    // Jam buka toko
    'open_hours' => env('WAGENT_OPEN_HOURS', 'Setiap hari 08.00 - 20.00 WIB'),

    // Nomor WhatsApp pemilik toko (penerima notifikasi persetujuan)
    'owner_phone' => env('WAGENT_OWNER_PHONE'),

    // Instruksi pembayaran yang dikirim setelah pesanan disetujui
    'payment_info' => env('WAGENT_PAYMENT_INFO', 'Transfer BCA 1234567890 a.n. Mama Rina'),

    // Ongkir flat kalau pesanan diantar (Rupiah)
    'shipping_fee' => (int) env('WAGENT_SHIPPING_FEE', 10000),

    // Pesanan minimal berapa hari sebelumnya (1 = H-1, 0 = boleh hari ini)
    'min_days_ahead' => (int) env('WAGENT_MIN_DAYS_AHEAD', 1),

];