<?php

namespace Tests\Feature;

use App\Models\StudyProgram;
use App\Models\Thesis;
use App\Models\User;
use App\Services\ThesisService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class ThesisTestCase extends KampusTestCase
{
    protected User $head;

    protected User $lect1;

    protected User $lect2;

    protected User $lect3;

    protected User $student;

    protected StudyProgram $si;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->si = StudyProgram::where('code', '57201')->firstOrFail();
        $this->head = $this->person('Kaprodi', '0100', 'kaprodi', $this->si);
        $this->lect1 = $this->person('Dosen Satu', '0101', 'dosen', $this->si);
        $this->lect2 = $this->person('Dosen Dua', '0102', 'dosen', $this->si);
        $this->lect3 = $this->person('Dosen Tiga', '0103', 'dosen', $this->si);
        $this->student = $this->person('Mahasiswa', '2157201001', 'mahasiswa', $this->si);
    }

    protected function person(string $name, string $number, string $role, ?StudyProgram $prodi = null): User
    {
        $u = User::create(['name' => $name, 'email' => $number.'@kampus.test', 'identity_number' => $number, 'study_program_id' => $prodi?->id, 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    protected function service(): ThesisService
    {
        return app(ThesisService::class);
    }

    protected function proposeData(array $over = []): array
    {
        return $over + ['title' => 'Sistem Informasi Peminjaman Alat Laboratorium Berbasis Web', 'field' => 'Rekayasa Perangkat Lunak', 'background' => str_repeat('Latar belakang penelitian yang cukup panjang. ', 5), 'method' => 'Prototipe'];
    }

    /** Tugas akhir yang sudah disetujui dengan pembimbing, tanggal persetujuan dimundurkan. */
    protected function approvedThesis(array $supervisors = null): Thesis
    {
        $t = $this->service()->propose($this->student, $this->proposeData(), null);
        $this->service()->reviewTitle($t, $this->head, 'approve', null, array_map(fn ($u) => $u->id, $supervisors ?? [$this->lect1]));
        $t->update(['approved_at' => now()->subDays(60)]);

        return $t->fresh();
    }

    protected function approvedLogs(Thesis $t, User $lecturer, int $n, int $startDaysAgo = 50): void
    {
        for ($i = 0; $i < $n; $i++) {
            $log = $this->service()->addLog($t, $this->student, ['lecturer_id' => $lecturer->id, 'met_on' => now()->subDays($startDaysAgo - $i)->toDateString(), 'topic' => 'Bimbingan '.$i, 'student_notes' => 'Uraian pertemuan bimbingan yang cukup panjang.'], null);
            $this->service()->reviewLog($log, $lecturer, true, 'Lanjutkan');
        }
    }

    protected function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('naskah.pdf', 300, 'application/pdf');
    }
}
