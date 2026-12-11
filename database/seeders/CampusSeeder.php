<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\Setting;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;

/** Profil kampus fiktif, fakultas, dan program studi (mode contoh). Sama di semua aplikasi kampus. */
class CampusSeeder extends Seeder
{
    public const PROGRAMS = [
        ['57201', 'FTIK', 'Sistem Informasi', 'S1', 'Baik Sekali', 'Andi Saputra, S.Kom., M.Kom.', 'Memadukan teknologi informasi dan proses bisnis: analisis sistem, basis data, ERP, dan tata kelola TI.'],
        ['55201', 'FTIK', 'Informatika', 'S1', 'Baik Sekali', 'Rizky Ananda, S.T., M.Kom.', 'Fokus pada rekayasa perangkat lunak, algoritma, kecerdasan buatan, dan jaringan komputer.'],
        ['61201', 'FEB', 'Manajemen', 'S1', 'Baik', 'Dr. Dewi Anggraini, S.E., M.M.', 'Manajemen pemasaran, keuangan, SDM, dan operasional dengan penguatan kewirausahaan.'],
        ['62201', 'FEB', 'Akuntansi', 'S1', 'Baik', 'Fajar Nugroho, S.E., M.Ak.', 'Akuntansi keuangan, perpajakan, audit, dan sistem informasi akuntansi.'],
        ['74201', 'FH', 'Ilmu Hukum', 'S1', 'Baik Sekali', 'Dr. Martin Sinaga, S.H., M.H.', 'Hukum perdata, pidana, tata negara, dan bisnis, dengan klinik hukum untuk praktik.'],
    ];

    public function run(): void
    {
        foreach ([
            'campus_name' => 'Universitas Cendekia Nusantara',
            'campus_address' => 'Jl. Cendekia Raya No. 17, Kota Medan, Sumatera Utara 20112',
            'campus_phone' => '(061) 456 7890',
            'campus_email' => 'info@cendekia-nusantara.ac.id',
            'campus_license' => 'SK Mendikbudristek No. 123/E/O/2019',
            'campus_rector' => 'Prof. Dr. Hendra Wijaya, M.Si.',
            'campus_hours' => 'Senin–Jumat 08.00–16.00, Sabtu 08.00–12.00',
            'campus_about' => 'Kampus swasta dengan lima program studi sarjana di bidang teknologi informasi, ekonomi, dan hukum. Perkuliahan pagi dan sore, kelas kecil, dan kurikulum yang dirancang bersama industri.',
            'campus_bank_name' => 'Bank Cendekia Nusantara',
            'campus_bank_account' => '700 123 4567',
            'campus_bank_holder' => 'Universitas Cendekia Nusantara',
        ] as $key => $value) {
            Setting::put($key, $value);
        }

        $faculties = [
            'FTIK' => Faculty::updateOrCreate(['code' => 'FTIK'], ['name' => 'Fakultas Teknik dan Ilmu Komputer', 'dean_name' => 'Dr. Budi Hartono, M.Kom.']),
            'FEB' => Faculty::updateOrCreate(['code' => 'FEB'], ['name' => 'Fakultas Ekonomi dan Bisnis', 'dean_name' => 'Dr. Dewi Anggraini, S.E., M.M.']),
            'FH' => Faculty::updateOrCreate(['code' => 'FH'], ['name' => 'Fakultas Hukum', 'dean_name' => 'Dr. Martin Sinaga, S.H., M.H.']),
        ];

        foreach (self::PROGRAMS as [$code, $faculty, $name, $degree, $accreditation, $head, $description]) {
            StudyProgram::updateOrCreate(['code' => $code], [
                'faculty_id' => $faculties[$faculty]->id, 'name' => $name, 'degree' => $degree, 'head_name' => $head,
                'accreditation' => $accreditation, 'description' => $description, 'is_active' => true,
            ]);
        }
    }
}
