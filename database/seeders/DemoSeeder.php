<?php

namespace Database\Seeders;

use App\Enums\ExamKind;
use App\Enums\ExamResult;
use App\Enums\ExamStatus;
use App\Enums\ThesisStatus;
use App\Models\Announcement;
use App\Models\StudyProgram;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/** Data contoh tugas akhir (fiktif): dosen, mahasiswa di berbagai tahap, bimbingan, dan ujian. */
class DemoSeeder extends Seeder
{
    private array $topics = [
        ['Diskusi latar belakang dan rumusan masalah', 'Membahas fenomena yang diangkat dan mempertajam rumusan masalah menjadi dua pertanyaan penelitian.', 'Batasi ruang lingkup pada satu unit kerja; tambahkan data awal.'],
        ['Kajian pustaka Bab II', 'Menyusun teori utama dan tiga penelitian terdahulu sebagai pembanding.', 'Tambahkan minimal lima jurnal lima tahun terakhir.'],
        ['Metodologi dan instrumen', 'Menentukan metode pengembangan dan teknik pengumpulan data (wawancara dan kuesioner).', 'Uji validitas kuesioner sebelum disebar.'],
        ['Revisi Bab I–III', 'Memperbaiki penulisan sesuai panduan dan merapikan sitasi.', 'Siap didaftarkan seminar proposal setelah revisi kecil.'],
        ['Analisis kebutuhan sistem', 'Membahas hasil wawancara pengguna dan daftar kebutuhan fungsional.', 'Buat use case diagram dan prioritaskan kebutuhan.'],
        ['Perancangan basis data', 'Mendiskusikan ERD dan normalisasi tabel.', 'Pisahkan tabel transaksi dan riwayat status.'],
        ['Implementasi modul utama', 'Menunjukkan prototipe modul transaksi dan laporan.', 'Tambahkan validasi input dan pesan galat yang jelas.'],
        ['Pengujian sistem', 'Menyusun skenario black-box dan hasil uji usability (SUS).', 'Laporkan skor SUS beserta interpretasinya.'],
        ['Bab IV hasil dan pembahasan', 'Membahas hasil pengujian dan kaitannya dengan rumusan masalah.', 'Kaitkan setiap temuan dengan penelitian terdahulu.'],
        ['Bab V dan abstrak', 'Menyusun kesimpulan, saran, dan abstrak dua bahasa.', 'Naskah siap didaftarkan sidang.'],
    ];

    public function run(): void
    {
        $si = StudyProgram::where('code', '57201')->firstOrFail();
        $if = StudyProgram::where('code', '55201')->firstOrFail();

        $admin = UserSeeder::make('admin.ta@kampus.test', 'Rina Marpaung', 'admin-tugas-akhir');
        $head = $this->lecturer('kaprodi.si@kampus.test', 'Dr. Andreas Ginting, M.Kom.', '0112047801', $si, 'Sistem Informasi Manajemen', 'kaprodi');
        $headIf = $this->lecturer('kaprodi.if@kampus.test', 'Dr. Yohana Sitepu, M.T.', '0115058202', $if, 'Data & Kecerdasan Buatan', 'kaprodi');
        $sari = $this->lecturer('dosen@kampus.test', 'Sari Wulandari, S.Kom., M.T.I.', '0121088503', $si, 'Rekayasa Perangkat Lunak');
        $budi = $this->lecturer('budi.hartono@kampus.test', 'Budi Hartono, S.T., M.Cs.', '0103038004', $si, 'Data & Kecerdasan Buatan');
        $maria = $this->lecturer('maria.tampubolon@kampus.test', 'Maria Tampubolon, S.Kom., M.Kom.', '0127098705', $si, 'Interaksi Manusia-Komputer');
        $joko = $this->lecturer('joko.prasetyo@kampus.test', 'Joko Prasetyo, M.T.', '0109077906', $si, 'Jaringan & Keamanan', 'dosen', 4);
        $dewi = $this->lecturer('dewi.lestari@kampus.test', 'Dewi Lestari, S.E., M.Ak.', '0130118807', $si, 'Akuntansi & Keuangan');
        $rudi = $this->lecturer('rudi.siahaan@kampus.test', 'Rudi Siahaan, S.Kom., M.Eng.', '0114068608', $if, 'Rekayasa Perangkat Lunak');

        $students = [
            ['mahasiswa@kampus.test', 'Nadia Putri Siregar'], ['2157201002', 'Kevin Simatupang'], ['2157201003', 'Ahmad Fauzi'],
            ['2157201004', 'Bella Simanjuntak'], ['2157201005', 'Christian Tarigan'], ['2157201006', 'Dinda Ayu Lestari'],
            ['2157201007', 'Erwin Saragih'], ['2157201008', 'Fitri Handayani'], ['2157201009', 'Gilang Ramadhan'],
            ['2157201010', 'Hana Nasution'], ['2157201011', 'Irfan Hakim Lubis'], ['2157201012', 'Josephine Manurung'],
            ['2157201013', 'Lukas Purba'], ['2157201014', 'Melati Sembiring'],
        ];
        $s = [];
        foreach ($students as $i => [$key, $name]) {
            $nim = '21572010'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $email = str_contains($key, '@') ? $key : $nim.'@student.kampus.test';
            $u = UserSeeder::make($email, $name, 'mahasiswa');
            $u->update(['identity_number' => $nim, 'study_program_id' => $si->id]);
            $s[] = $u;
        }
        $ifStudent = UserSeeder::make('2155201001@student.kampus.test', 'Rafael Ginting', 'mahasiswa');
        $ifStudent->update(['identity_number' => '2155201001', 'study_program_id' => $if->id]);

        // 1. Akun mahasiswa demo: tahap proposal, 3 bimbingan disetujui + 1 menunggu paraf.
        $t = $this->thesis($s[0], 'Sistem Informasi Peminjaman Ruang dan Alat Laboratorium Berbasis Web dengan Notifikasi Otomatis', 'Rekayasa Perangkat Lunak', ThesisStatus::Proposal, $head, '-75 days', [$sari, $maria]);
        $this->logs($t, [[$sari, -70], [$maria, -55], [$sari, -40]]);
        $this->logs($t, [[$sari, -3]], 'pending', 3);

        // 2. Judul menunggu tinjauan kaprodi.
        $this->thesis($s[1], 'Analisis Sentimen Ulasan Aplikasi Transportasi Daring Menggunakan Metode Naive Bayes', 'Data & Kecerdasan Buatan', ThesisStatus::Submitted, null, '-4 days');
        $this->thesis($s[2], 'Perancangan Dasbor Kinerja Keuangan UMKM Kopi di Kabupaten Karo', 'Sistem Informasi Manajemen', ThesisStatus::Submitted, null, '-2 days');
        $this->thesis($s[3], 'Evaluasi Usability Portal Akademik Mahasiswa Menggunakan System Usability Scale', 'Interaksi Manusia-Komputer', ThesisStatus::Submitted, null, '-1 day');

        // 3. Diminta perbaikan.
        $rev = $this->thesis($s[4], 'Sistem Informasi Desa', 'Sistem Informasi Manajemen', ThesisStatus::Revision, $head, '-10 days');
        $rev->update(['review_note' => 'Judul terlalu luas. Sebutkan layanan desa yang dibahas dan lokasi penelitian.']);

        // 4. Seminar didaftarkan, menunggu dijadwalkan.
        $t = $this->thesis($s[5], 'Penerapan Metode Scrum pada Pengembangan Aplikasi Kasir Koperasi Mahasiswa', 'Rekayasa Perangkat Lunak', ThesisStatus::Proposal, $head, '-120 days', [$sari]);
        $this->logs($t, [[$sari, -110], [$sari, -95], [$sari, -80], [$sari, -60], [$sari, -30]]);
        $this->exam($t, ExamKind::Seminar, ExamStatus::Requested, null, null, []);

        // 5. Seminar kemarin, menunggu nilai (dosen demo belum menilai).
        $t = $this->thesis($s[6], 'Klasifikasi Tingkat Kematangan Buah Jeruk Berastagi Berbasis Citra Menggunakan CNN', 'Data & Kecerdasan Buatan', ThesisStatus::Proposal, $head, '-140 days', [$budi]);
        $this->logs($t, [[$budi, -130], [$budi, -110], [$budi, -90], [$budi, -70], [$budi, -50]]);
        $this->exam($t, ExamKind::Seminar, ExamStatus::Scheduled, now()->subDay()->setTime(9, 0), 'Ruang Sidang 1', [[$sari, 'ketua', 80], [$maria, 'penguji', null], [$budi, 'pembimbing', 84]]);

        // 6. Seminar akan datang (tampil di jadwal publik).
        $t = $this->thesis($s[7], 'Sistem Rekomendasi Destinasi Wisata Danau Toba Berbasis Content-Based Filtering', 'Data & Kecerdasan Buatan', ThesisStatus::Proposal, $head, '-100 days', [$budi, $sari]);
        $this->logs($t, [[$budi, -90], [$sari, -75], [$budi, -60], [$budi, -35]]);
        $this->exam($t, ExamKind::Seminar, ExamStatus::Scheduled, now()->addWeekdays(2)->setTime(10, 0), 'Ruang Sidang 2', [[$maria, 'ketua', null], [$budi, 'pembimbing', null], [$sari, 'pembimbing', null]]);

        // 7. Tahap penelitian, sidang minggu depan.
        $t = $this->thesis($s[8], 'Rancang Bangun Aplikasi Pemantauan Kehadiran Karyawan Berbasis Lokasi', 'Rekayasa Perangkat Lunak', ThesisStatus::Research, $head, '-240 days', [$sari, $joko]);
        $this->logs($t, [[$sari, -230], [$joko, -210], [$sari, -190], [$sari, -170], [$joko, -120], [$sari, -100], [$sari, -70], [$joko, -40], [$sari, -15]]);
        $this->finishedExam($t, ExamKind::Seminar, now()->subDays(150), [[$maria, 'ketua', 78], [$sari, 'pembimbing', 82], [$joko, 'pembimbing', 80]], ExamResult::PassedWithRevision);
        $this->exam($t, ExamKind::Defense, ExamStatus::Scheduled, now()->addWeekdays(5)->setTime(13, 0), 'Ruang Sidang 1', [[$head, 'ketua', null], [$maria, 'penguji', null], [$sari, 'pembimbing', null], [$joko, 'pembimbing', null]]);

        // 8. Tahap penelitian, sedang menulis.
        $t = $this->thesis($s[9], 'Audit Keamanan Jaringan Nirkabel Kampus Menggunakan Framework OWASP', 'Jaringan & Keamanan', ThesisStatus::Research, $head, '-200 days', [$joko]);
        $this->logs($t, [[$joko, -190], [$joko, -170], [$joko, -150], [$joko, -130], [$joko, -45]]);
        $this->logs($t, [[$joko, -2]], 'pending', 6);
        $this->finishedExam($t, ExamKind::Seminar, now()->subDays(120), [[$sari, 'ketua', 76], [$joko, 'pembimbing', 79]], ExamResult::Passed);

        // 9. Mandek: tidak bimbingan lebih dari 60 hari.
        $t = $this->thesis($s[10], 'Sistem Pendukung Keputusan Pemilihan Pemasok Bahan Baku dengan Metode AHP', 'Sistem Informasi Manajemen', ThesisStatus::Proposal, $head, '-180 days', [$dewi]);
        $this->logs($t, [[$dewi, -170], [$dewi, -100]]);

        // 10. Lulus.
        foreach ([[$s[11], 'Pengembangan Aplikasi Bank Sampah Berbasis Android untuk Kelurahan Padang Bulan', 'Rekayasa Perangkat Lunak', [$sari, $maria], 88], [$s[12], 'Analisis Penerimaan E-Learning Menggunakan Technology Acceptance Model', 'Interaksi Manusia-Komputer', [$maria], 81], [$s[13], 'Sistem Informasi Akuntansi Persediaan pada Toko Bangunan', 'Akuntansi & Keuangan', [$dewi, $budi], 74]] as [$st, $title, $field, $sups, $score]) {
            $t = $this->thesis($st, $title, $field, ThesisStatus::Research, $head, '-330 days', $sups);
            $logs = [];
            for ($k = 0; $k < 9; $k++) {
                $logs[] = [$sups[$k % count($sups)], -320 + $k * 30];
            }
            $this->logs($t, $logs);
            $this->finishedExam($t, ExamKind::Seminar, now()->subDays(220), [[$joko, 'ketua', $score - 3], ...array_map(fn ($u) => [$u, 'pembimbing', $score - 1], $sups)], ExamResult::Passed);
            $exam = $this->finishedExam($t, ExamKind::Defense, now()->subDays(20), [[$head, 'ketua', $score], [$budi === $sups[0] || in_array($budi, $sups, true) ? $joko : $budi, 'penguji', $score + 2], ...array_map(fn ($u) => [$u, 'pembimbing', $score - 1], $sups)], ExamResult::Passed);
            $t->update(['status' => ThesisStatus::Finished, 'final_score' => $exam->score, 'final_letter' => Thesis::letterFor($exam->score), 'finished_at' => $exam->finalized_at, 'final_path' => $exam->draft_path, 'final_name' => $exam->draft_name]);
        }

        // Prodi lain (tidak terlihat oleh kaprodi SI).
        $this->thesis($ifStudent, 'Optimasi Rute Pengiriman Logistik Menggunakan Algoritma Genetika', 'Data & Kecerdasan Buatan', ThesisStatus::Submitted, null, '-3 days');

        Announcement::create([
            'title' => 'Batas pendaftaran sidang akhir semester ganjil', 'category' => 'akademik',
            'body' => "Pendaftaran sidang akhir untuk wisuda periode berikutnya ditutup 20 Desember.\nPastikan kartu bimbingan memuat minimal ".config('kampus.min_logs_defense').' bimbingan yang disetujui dari setiap pembimbing, dan unggah naskah lengkap dalam PDF.',
            'is_published' => true, 'published_at' => now()->subDays(2), 'author_id' => $admin->id,
        ]);
        Announcement::create([
            'title' => 'Panduan penulisan tugas akhir edisi terbaru', 'category' => 'akademik',
            'body' => "Panduan penulisan tugas akhir telah diperbarui: format sitasi APA edisi 7 dan batas kemiripan naskah 25%.\nUnduh panduan di sekretariat program studi.",
            'is_published' => true, 'published_at' => now()->subDays(12), 'author_id' => $admin->id,
        ]);
    }

    private function lecturer(string $email, string $name, string $nidn, StudyProgram $prodi, string $expertise, string $role = 'dosen', ?int $quota = null): User
    {
        $u = UserSeeder::make($email, $name, $role);
        $u->update(['identity_number' => $nidn, 'study_program_id' => $prodi->id, 'expertise' => $expertise, 'supervision_quota' => $quota]);

        return $u;
    }

    private function thesis(User $student, string $title, string $field, ThesisStatus $status, ?User $head, string $when, array $sups = []): Thesis
    {
        $at = now()->modify($when);
        $t = Thesis::create([
            'student_id' => $student->id, 'study_program_id' => $student->study_program_id, 'title' => $title, 'field' => $field,
            'background' => 'Penelitian ini berangkat dari permasalahan nyata yang ditemui di lapangan: proses yang masih manual, data yang tersebar, dan keputusan yang lambat. '
                .'Rumusan masalahnya adalah bagaimana merancang solusi yang tepat guna serta bagaimana mengukur dampaknya bagi pengguna.',
            'method' => 'Studi kasus dengan wawancara dan observasi; pengembangan memakai model prototipe; evaluasi dengan pengujian fungsional dan kuesioner.',
            'status' => $status, 'reviewed_by' => $head?->id, 'approved_at' => $sups ? $at->copy()->addDays(3) : null,
        ]);
        $t->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        foreach ($sups as $i => $u) {
            $t->supervisors()->attach($u->id, ['position' => $i + 1]);
        }

        return $t;
    }

    /** @param array<int, array{0: User, 1: int}> $entries [dosen, hari relatif] */
    private function logs(Thesis $t, array $entries, string $status = 'approved', int $offset = 0): void
    {
        foreach ($entries as $i => [$lecturer, $day]) {
            [$topic, $notes, $advice] = $this->topics[($t->logs()->count() + $i + $offset) % count($this->topics)];
            $date = now()->addDays($day)->startOfDay();
            $t->logs()->create([
                'lecturer_id' => $lecturer->id, 'met_on' => $date->toDateString(), 'mode' => $i % 3 === 2 ? 'daring' : 'luring',
                'topic' => $topic, 'student_notes' => $notes, 'status' => $status,
                'lecturer_notes' => $status === 'approved' ? $advice : null,
                'reviewed_at' => $status === 'approved' ? $date->copy()->addDay()->setTime(15, 0) : null,
            ]);
        }
    }

    private function exam(Thesis $t, ExamKind $kind, ExamStatus $status, ?Carbon $at, ?string $room, array $examiners): ThesisExam
    {
        $e = $t->exams()->create(['kind' => $kind, 'status' => $status, 'scheduled_at' => $at, 'room' => $room, 'draft_path' => $this->sample($t, $kind), 'draft_name' => ($kind === ExamKind::Seminar ? 'proposal-' : 'naskah-').$t->student->identity_number.'.pdf']);
        foreach ($examiners as [$u, $role, $score]) {
            $e->examiners()->create(['lecturer_id' => $u->id, 'role' => $role, 'score' => $score, 'scored_at' => $score !== null ? now()->subHours(3) : null, 'notes' => $score !== null ? 'Perbaiki penulisan rumusan masalah dan konsistensi istilah.' : null]);
        }

        return $e;
    }

    private function finishedExam(Thesis $t, ExamKind $kind, Carbon $at, array $examiners, ExamResult $result): ThesisExam
    {
        $at = $at->copy()->setTime(9, 0);
        $e = $this->exam($t, $kind, ExamStatus::Finished, $at, 'Ruang Sidang '.(($t->id % 2) + 1), $examiners);
        $avg = round((float) $e->examiners()->avg('score'), 2);
        static $seq = [];
        $key = $kind->value.$at->year;
        $seq[$key] = ($seq[$key] ?? 0) + 1;
        $roman = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$at->month];
        $e->update(['score' => $avg, 'result' => $result, 'finalized_at' => $at->copy()->addHours(2),
            'minutes_number' => sprintf('%03d/%s/%s/%s/%d', $seq[$key], $kind === ExamKind::Seminar ? 'BA-SEM' : 'BA-SID', $t->studyProgram->code, $roman, $at->year)]);

        return $e;
    }

    private function sample(Thesis $t, ExamKind $kind): string
    {
        $path = 'theses/'.$t->id.'/exams/'.$kind->value.'.pdf';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, \App\Support\Pdf::render('pdf.sample-document', ['title' => $kind->label().' — '.$t->title, 'name' => $t->student->name]));

        return $path;
    }
}
