<?php

// Pengaturan toko WAgent UMKM
return [

    // Nama toko yang dipakai di pesan ke pembeli
    'store_name' => env('WAGENT_STORE_NAME', 'Dapur Mama Rina'),

    // Nomor WhatsApp pemilik toko (penerima notifikasi persetujuan)
    'owner_phone' => env('WAGENT_OWNER_PHONE'),

    // Instruksi pembayaran yang dikirim setelah pesanan disetujui
    'payment_info' => env('WAGENT_PAYMENT_INFO', 'Transfer BCA 1234567890 a.n. Mama Rina'),

];