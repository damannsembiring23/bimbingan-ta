<?php

return [
    /*
    | Mode QRIS otomatis:
    |  simulation = QR dibuat oleh aplikasi sendiri, pembayaran disimulasikan dengan tombol (untuk latihan/demo).
    |  sandbox    = QR asli dari Midtrans Sandbox (uang bohongan, dibayar lewat simulator Midtrans).
    |  production = QR asli, uang sungguhan masuk ke akun Midtrans kampus.
    */
    'mode' => env('PAYMENT_GATEWAY_MODE', 'simulation'),

    // Masa berlaku satu QR (menit). Lewat dari ini QR kedaluwarsa dan kasir membuat QR baru.
    'qris_expiry_minutes' => (int) env('QRIS_EXPIRY_MINUTES', 15),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'sandbox_url' => 'https://api.sandbox.midtrans.com',
        'production_url' => 'https://api.midtrans.com',
        'simulator_url' => 'https://simulator.sandbox.midtrans.com/openapi/qris/index',
        'timeout' => 20,
    ],
];
