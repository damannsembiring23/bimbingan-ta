<?php

// Alamat portal kampus dan semua aplikasi, supaya saling tertaut.
// Saat dipasang di server, cukup ubah lewat .env (mis. JARINGAN_PMB_URL=https://pmb.kampus.ac.id).
return [
    'current' => 'bimbingan',
    'portal' => env('JARINGAN_PORTAL_URL', 'http://localhost:8008'),
    'apps' => [
        'siakad' => ['SIAKAD', env('JARINGAN_SIAKAD_URL', 'http://localhost:8000')],
        'pmb' => ['PMB', env('JARINGAN_PMB_URL', 'http://localhost:8001')],
        'layanan' => ['Layanan Akademik', env('JARINGAN_LAYANAN_URL', 'http://localhost:8002')],
        'elearning' => ['E-Learning', env('JARINGAN_ELEARNING_URL', 'http://localhost:8003')],
        'bimbingan' => ['Bimbingan TA', env('JARINGAN_BIMBINGAN_URL', 'http://localhost:8004')],
        'kkn' => ['KKN', env('JARINGAN_KKN_URL', 'http://localhost:8005')],
        'repository' => ['Repository', env('JARINGAN_REPOSITORY_URL', 'http://localhost:8006')],
        'keuangan' => ['Keuangan & Karier', env('JARINGAN_KEUANGAN_URL', 'http://localhost:8007')],
    ],
];
