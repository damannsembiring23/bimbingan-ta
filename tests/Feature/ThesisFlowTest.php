<?php

namespace Tests\Feature;

use App\Enums\ExamKind;
use App\Enums\ExamResult;
use App\Enums\ExamStatus;
use App\Enums\ThesisStatus;
use App\Livewire\Head\TitleReviews;
use App\Livewire\Student\MyThesis;
use App\Livewire\Thesis\ThesisShow;
use App\Models\Thesis;
use Livewire\Livewire;

class ThesisFlowTest extends ThesisTestCase
{
    public function test_mahasiswa_mengajukan_judul_lalu_tidak_bisa_mengajukan_lagi(): void
    {
        Livewire::actingAs($this->student)->test(MyThesis::class)
            ->set('form.title', 'Judul')->call('submit')->assertHasErrors(['form.title', 'form.field', 'form.background']);

        Livewire::actingAs($this->student)->test(MyThesis::class)
            ->set('form', $this->proposeData())->call('submit')->assertRedirect();
        $t = Thesis::firstOrFail();
        $this->assertSame(ThesisStatus::Submitted, $t->status);

        $this->expectExceptionMessage('menunggu ditinjau');
        $this->service()->propose($this->student, $this->proposeData(), null);
    }

    public function test_kaprodi_minta_perbaikan_lalu_mahasiswa_kirim_ulang_baris_yang_sama(): void
    {
        $t = $this->service()->propose($this->student, $this->proposeData(['title' => 'Sistem Informasi Desa yang terlalu luas']), null);
        Livewire::actingAs($this->head)->test(TitleReviews::class)->call('open', $t->id)->set('decision', 'revise')->call('decide')
            ->assertDispatched('notify', fn ($n, $p) => ($p['type'] ?? '') === 'error');
        Livewire::actingAs($this->head)->test(TitleReviews::class)->call('open', $t->id)->set('decision', 'revise')->set('note', 'Persempit lokasi')->call('decide');
        $this->assertSame(ThesisStatus::Revision, $t->fresh()->status);

        Livewire::actingAs($this->student)->test(MyThesis::class)->assertSet('form.title', 'Sistem Informasi Desa yang terlalu luas')
            ->set('form.title', 'Sistem Informasi Layanan Surat Desa Lingga')->call('submit');
        $this->assertSame(1, Thesis::count());
        $this->assertSame(ThesisStatus::Submitted, $t->fresh()->status);
    }

    public function test_persetujuan_memeriksa_pembimbing_dan_kuota(): void
    {
        $t = $this->service()->propose($this->student, $this->proposeData(), null);
        foreach ([[[], 'Pilih pembimbing utama'], [[$this->lect1->id, $this->lect1->id], 'berbeda'], [[$this->student->id], 'Mahasiswa tidak bisa'], [[$this->head->id + 999], 'dosen yang terdaftar']] as [$ids, $msg]) {
            try {
                $this->service()->reviewTitle($t, $this->head, 'approve', null, $ids);
                $this->fail('Harus ditolak: '.$msg);
            } catch (\App\Exceptions\BusinessRuleException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }

        $this->lect1->update(['supervision_quota' => 0]);
        $this->expectExceptionMessage('kuota penuh');
        $this->service()->reviewTitle($t, $this->head, 'approve', null, [$this->lect1->id]);
    }

    public function test_kaprodi_prodi_lain_tidak_berwenang(): void
    {
        $other = $this->person('Kaprodi IF', '0200', 'kaprodi', \App\Models\StudyProgram::where('code', '55201')->first());
        $t = $this->service()->propose($this->student, $this->proposeData(), null);
        $this->actingAs($other)->get(route('theses.show', $t))->assertForbidden();
        $this->expectExceptionMessage('Hanya kaprodi');
        $this->service()->reviewTitle($t, $other, 'approve', null, [$this->lect1->id]);
    }

    public function test_kartu_bimbingan_dan_paraf_dosen(): void
    {
        $t = $this->approvedThesis([$this->lect1, $this->lect2]);

        Livewire::actingAs($this->student)->test(ThesisShow::class, ['thesis' => $t])
            ->set('log.lecturer_id', (string) $this->lect3->id)->set('log.topic', 'Bab I')->set('log.student_notes', 'Membahas rumusan masalah secara rinci.')
            ->call('saveLog')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'salah satu pembimbing'))
            ->set('log.lecturer_id', (string) $this->lect1->id)->set('log.met_on', now()->addDay()->toDateString())
            ->call('saveLog')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'masa depan'))
            ->set('log.met_on', now()->toDateString())->call('saveLog');
        $log = $t->logs()->firstOrFail();
        $this->assertSame('pending', $log->status);

        Livewire::actingAs($this->lect2)->test(ThesisShow::class, ['thesis' => $t])->call('reviewLog', $log->id, true)
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'dosen yang ditemui'));
        Livewire::actingAs($this->lect1)->test(ThesisShow::class, ['thesis' => $t])->call('reviewLog', $log->id, false)
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'alasan'))
            ->set("logNotes.{$log->id}", 'Bagus, lanjut Bab II')->call('reviewLog', $log->id, true);
        $this->assertSame('approved', $log->fresh()->status);
        $this->assertSame(1, $t->approvedLogCount());

        $this->actingAs($this->student)->get(route('theses.card', $t))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->lect3)->get(route('theses.card', $t))->assertForbidden();
    }

    public function test_seminar_butuh_minimal_bimbingan_dan_jadwal_tidak_boleh_bentrok(): void
    {
        $t = $this->approvedThesis();
        $this->approvedLogs($t, $this->lect1, 3);
        try {
            $this->service()->requestExam($t, $this->student, null, $this->pdf());
            $this->fail('Harus ditolak');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('minimal 4', $e->getMessage());
        }
        $this->approvedLogs($t, $this->lect1, 1, 10);
        $exam = $this->service()->requestExam($t, $this->student, 'Hindari Jumat', $this->pdf());
        $this->assertSame(ExamKind::Seminar, $exam->kind);

        // Mahasiswa lain sudah terjadwal dengan penguji lect2 pukul 09.00 di Ruang 1.
        $other = $this->person('Lain', '2157201002', 'mahasiswa', $this->si);
        $t2 = Thesis::create(['student_id' => $other->id, 'study_program_id' => $this->si->id, 'title' => 'Lain', 'field' => 'Manajemen', 'background' => 'x', 'status' => ThesisStatus::Proposal, 'approved_at' => now()->subMonth()]);
        $t2->supervisors()->attach($this->lect3->id, ['position' => 1]);
        $e2 = $t2->exams()->create(['kind' => ExamKind::Seminar, 'status' => ExamStatus::Requested]);
        $at = now()->addDays(3)->setTime(9, 0);
        $this->service()->schedule($e2, $this->head, $at, 'Ruang 1', [$this->lect2->id]);

        foreach ([[$at->copy()->addMinutes(30), 'Ruang 1', [$this->head->id], 'Ruang Ruang 1'], [$at->copy()->addHour(), 'Ruang 2', [$this->lect2->id], 'Dosen Dua sudah menguji'], [$at, 'Ruang 2', [$this->lect1->id], 'otomatis ikut menguji'], [now()->subHour(), 'Ruang 2', [$this->head->id], 'masa depan']] as [$when, $room, $ids, $msg]) {
            try {
                $this->service()->schedule($exam, $this->head, $when, $room, $ids);
                $this->fail('Harus ditolak: '.$msg);
            } catch (\App\Exceptions\BusinessRuleException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
        $exam = $this->service()->schedule($exam, $this->head, $at->copy()->addMinutes(90), 'Ruang 1', [$this->head->id, $this->lect2->id]);
        $this->assertSame(['ketua', 'penguji', 'pembimbing'], $exam->examiners->pluck('role')->all());
        $this->get(route('public.schedule'))->assertOk()->assertSee($t->title);
    }

    public function test_penilaian_penetapan_seminar_lalu_sidang_sampai_lulus(): void
    {
        $t = $this->approvedThesis([$this->lect1, $this->lect2]);
        $this->approvedLogs($t, $this->lect1, 4);
        $exam = $this->service()->requestExam($t, $this->student, null, $this->pdf());
        $exam = $this->service()->schedule($exam, $this->head, now()->addDay()->setTime(9, 0), 'Ruang 1', [$this->lect3->id]);

        try {
            $this->service()->score($exam, $this->lect3, 80, null);
            $this->fail('Belum dimulai');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('setelah ujian dimulai', $e->getMessage());
        }
        $this->travel(2)->days();

        Livewire::actingAs($this->lect3)->test(ThesisShow::class, ['thesis' => $t])
            ->set("scores.{$exam->id}.score", 78)->call('saveScore', $exam->id)
            ->call('finalize', $exam->id)->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'Masih menunggu nilai dari: Dosen Satu, Dosen Dua'));
        $this->service()->score($exam, $this->lect1, 82, 'Rapikan Bab II');
        $this->service()->score($exam, $this->lect2, 80, null);
        Livewire::actingAs($this->lect3)->test(ThesisShow::class, ['thesis' => $t])->set('needsRevision', true)->call('finalize', $exam->id);

        $exam->refresh();
        $this->assertSame(ExamResult::PassedWithRevision, $exam->result);
        $this->assertSame(80.0, $exam->score);
        $this->assertMatchesRegularExpression('#^001/BA-SEM/57201/[IVX]+/\d{4}$#', $exam->minutes_number);
        $this->assertSame(ThesisStatus::Research, $t->fresh()->status);
        $this->actingAs($this->student)->get(route('exams.minutes', $exam))->assertOk();

        // Sidang: perlu 8 bimbingan dan dari setiap pembimbing.
        $this->approvedLogs($t, $this->lect1, 4, 20);
        try {
            $this->service()->requestExam($t, $this->student, null, $this->pdf());
            $this->fail('Butuh bimbingan dosen kedua');
        } catch (\App\Exceptions\BusinessRuleException $e) {
            $this->assertStringContainsString('Dosen Dua', $e->getMessage());
        }
        $this->approvedLogs($t, $this->lect2, 1, 5);
        $def = $this->service()->requestExam($t, $this->student, null, $this->pdf());
        $this->assertSame(ExamKind::Defense, $def->kind);
        $def = $this->service()->schedule($def, $this->head, now()->addHour(), 'Ruang 2', [$this->head->id]);
        $this->travel(2)->hours();
        foreach ([[$this->head, 90], [$this->lect1, 85], [$this->lect2, 86]] as [$u, $score]) {
            $this->service()->score($def, $u, $score, null);
        }
        $this->service()->finalize($def, $this->head, false, null);

        $t->refresh();
        $this->assertSame(ThesisStatus::Finished, $t->status);
        $this->assertSame(87.0, $t->final_score);
        $this->assertSame('A', $t->final_letter);
        $this->assertNotNull($t->final_path);
        $this->assertSame(0, $this->lect1->fresh()->activeSupervisionCount());
    }

    public function test_tidak_lulus_bila_rata_rata_di_bawah_batas_dan_bisa_daftar_ulang(): void
    {
        $t = $this->approvedThesis();
        $this->approvedLogs($t, $this->lect1, 4);
        $exam = $this->service()->requestExam($t, $this->student, null, $this->pdf());
        $exam = $this->service()->schedule($exam, $this->head, now()->addHour(), 'Ruang 1', [$this->lect2->id]);
        $this->travel(2)->hours();
        $this->service()->score($exam, $this->lect1, 55, null);
        $this->service()->score($exam, $this->lect2, 50, null);
        $this->service()->finalize($exam, $this->head, false, 'Perbaiki metodologi');

        $this->assertSame(ExamResult::Failed, $exam->fresh()->result);
        $this->assertSame(ThesisStatus::Proposal, $t->fresh()->status);
        $again = $this->service()->requestExam($t, $this->student, null, $this->pdf());
        $this->assertSame(ExamStatus::Requested, $again->status);
    }

    public function test_rekap_dan_ekspor_hanya_untuk_kaprodi(): void
    {
        $this->approvedThesis();
        $this->actingAs($this->head)->get(route('head.theses'))->assertOk()->assertSee('Sistem Informasi Peminjaman');
        $this->actingAs($this->head)->get(route('theses.export'))->assertOk();
        $this->actingAs($this->lect1)->get(route('theses.export'))->assertForbidden();
        $this->actingAs($this->student)->get(route('head.titles'))->assertForbidden();
    }
}
