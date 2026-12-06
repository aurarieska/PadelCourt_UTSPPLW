<?php

// Konfigurasi Midtrans (SANDBOX saja). Kunci hanya dibaca dari .env, jangan ditulis di sini.
return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    // Proyek ini sengaja dikunci ke Sandbox (keputusan A1)
    'is_production' => false,

    // Snap.js versi Sandbox
    'snap_js_url' => 'https://app.sandbox.midtrans.com/snap/snap.js',

    // Batas bayar pesanan daring (menit). Kedaluwarsa Midtrans diselaraskan dengan batas_bayar.
    'batas_bayar_menit' => 30,

    // Toleransi (menit) setelah batas_bayar sebelum scheduler membatalkan pesanan
    // yang di Midtrans masih "pending" (memberi waktu notifikasi expire/settlement datang).
    'tenggang_menit' => 5,
];
