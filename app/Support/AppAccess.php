<?php

namespace App\Support;

class AppAccess
{
    public const PERMISSIONS = [
        'thesis.own' => 'Mahasiswa: mengajukan judul, mencatat bimbingan, mendaftar seminar & sidang',
        'thesis.supervise' => 'Dosen: membimbing (paraf kartu bimbingan) dan menguji',
        'theses.review' => 'Kaprodi: menyetujui judul, menetapkan pembimbing, menjadwalkan ujian (prodi sendiri)',
        'theses.manage' => 'Pengelola: semua prodi, kuota dosen, rekap',
    ];

    public const ROLES = [
        'mahasiswa' => ['dashboard.view', 'thesis.own'],
        'dosen' => ['dashboard.view', 'thesis.supervise'],
        'kaprodi' => ['dashboard.view', 'thesis.supervise', 'theses.review', 'reports.view'],
        'admin-tugas-akhir' => ['dashboard.view', 'theses.manage', 'master.manage', 'announcements.manage', 'reports.view'],
    ];
}
