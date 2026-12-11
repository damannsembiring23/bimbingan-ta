<?php

return [
    'app_title' => env('KAMPUS_APP_TITLE', 'Sistem Bimbingan Tugas Akhir'),
    'app_tagline' => env('KAMPUS_APP_TAGLINE', 'Dari pengajuan judul sampai sidang: pembimbing ditetapkan kaprodi, kartu bimbingan diparaf daring, seminar dan sidang terjadwal tanpa bentrok.'),
    'login_hint' => env('KAMPUS_LOGIN_HINT', 'Mahasiswa dan dosen: masuk dengan akun kampus.'),
    'quick_accounts' => [
        'mahasiswa@kampus.test' => 'Mahasiswa', 'dosen@kampus.test' => 'Dosen', 'kaprodi.si@kampus.test' => 'Kaprodi', 'admin.ta@kampus.test' => 'Pengelola', 'admin@kampus.test' => 'Admin',
    ],
    'developer' => [
        'name' => env('KAMPUS_DEVELOPER_NAME', 'Daman Sembiring'),
        'url' => env('KAMPUS_DEVELOPER_URL', 'https://github.com/damannsembiring23'),
    ],
    'support_contact' => env('KAMPUS_SUPPORT_CONTACT', 'Sekretariat prodi: (061) 456 7891'),
    'version' => env('KAMPUS_VERSION', '1.0.0'),
    'demo' => (bool) env('KAMPUS_DEMO', false),
    'max_upload_kb' => 10240,

    // Aturan tugas akhir
    'min_logs_seminar' => (int) env('KAMPUS_MIN_LOGS_SEMINAR', 4),
    'min_logs_defense' => (int) env('KAMPUS_MIN_LOGS_DEFENSE', 8),
    'default_quota' => (int) env('KAMPUS_DEFAULT_QUOTA', 10),
    'exam_minutes' => (int) env('KAMPUS_EXAM_MINUTES', 90),
    'pass_score' => (float) env('KAMPUS_PASS_SCORE', 60),
    'fields' => ['Rekayasa Perangkat Lunak', 'Sistem Informasi Manajemen', 'Data & Kecerdasan Buatan', 'Jaringan & Keamanan', 'Interaksi Manusia-Komputer', 'Akuntansi & Keuangan', 'Manajemen', 'Hukum'],
];
