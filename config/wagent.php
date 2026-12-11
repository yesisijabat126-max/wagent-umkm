<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Profil toko
    |--------------------------------------------------------------------------
    | Nilai di sini hanya bawaan. Yang dipakai adalah isian di halaman
    | Pengaturan (tabel settings), dimuat oleh AppServiceProvider.
    */

    'store_name' => env('WAGENT_STORE_NAME', 'Dapur Mama Rina'),
    'store_address' => env('WAGENT_STORE_ADDRESS', 'Laguboti, Toba'),
    'open_hours' => env('WAGENT_OPEN_HOURS', 'Setiap hari, 08.00 - 20.00'),
    'owner_phone' => env('WAGENT_OWNER_PHONE', ''),

    /*
    |--------------------------------------------------------------------------
    | Pesanan dan pengiriman
    |--------------------------------------------------------------------------
    */

    'shipping_fee' => (int) env('WAGENT_SHIPPING_FEE', 10000),
    'min_days_ahead' => (int) env('WAGENT_MIN_DAYS_AHEAD', 1),

    /*
    |--------------------------------------------------------------------------
    | Metode pembayaran
    |--------------------------------------------------------------------------
    */

    'pay_transfer' => true,
    'bank_info' => env('WAGENT_BANK_INFO', 'BCA 1234567890 a.n. Mama Rina'),

    'pay_ewallet' => false,
    'ewallet_info' => '',

    'pay_qris' => false,
    'qris_image' => '',

    'pay_cod' => false,

    // Teks rekening untuk bagian kode yang masih membaca payment_info.
    // Diisi otomatis oleh AppServiceProvider.
    'payment_info' => env('WAGENT_BANK_INFO', 'BCA 1234567890 a.n. Mama Rina'),

];