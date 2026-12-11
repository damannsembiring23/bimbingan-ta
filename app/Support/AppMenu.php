<?php

namespace App\Support;

use App\Models\User;

class AppMenu
{
    public static function sections(): array
    {
        return [
            'Tugas akhir' => [
                ['label' => 'Tugas akhir saya', 'route' => 'theses.mine', 'match' => 'theses.mine|theses.show', 'can' => 'thesis.own', 'icon' => 'book'],
                ['label' => 'Mahasiswa bimbingan', 'route' => 'lecturer.supervisees', 'match' => 'lecturer.supervisees|theses.show', 'can' => 'thesis.supervise', 'icon' => 'users', 'badge' => 'to_sign'],
                ['label' => 'Jadwal menguji', 'route' => 'lecturer.exams', 'match' => 'lecturer.exams', 'can' => 'thesis.supervise', 'icon' => 'calendar', 'badge' => 'to_score'],
            ],
            'Program studi' => [
                ['label' => 'Pengajuan judul', 'route' => 'head.titles', 'match' => 'head.titles', 'can' => 'theses.review|theses.manage', 'icon' => 'inbox', 'badge' => 'titles'],
                ['label' => 'Seminar & sidang', 'route' => 'head.exams', 'match' => 'head.exams', 'can' => 'theses.review|theses.manage', 'icon' => 'award', 'badge' => 'exams'],
                ['label' => 'Rekap tugas akhir', 'route' => 'head.theses', 'match' => 'head.theses|theses.show', 'can' => 'theses.review|theses.manage', 'icon' => 'chart'],
                ['label' => 'Beban dosen', 'route' => 'head.lecturers', 'match' => 'head.lecturers', 'can' => 'theses.review|theses.manage', 'icon' => 'user-cog'],
            ],
        ];
    }

    public static function hasProfile(User $user, string $requires): bool
    {
        return true;
    }
}
