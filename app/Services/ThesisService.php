<?php

namespace App\Services;

use App\Enums\ExamKind;
use App\Enums\ExamResult;
use App\Enums\ExamStatus;
use App\Enums\ThesisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ExamExaminer;
use App\Models\SupervisionLog;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Alur tugas akhir: pengajuan judul → penetapan pembimbing → kartu bimbingan →
 * seminar proposal → penelitian → sidang akhir → lulus.
 */
class ThesisService
{
    /** Ajukan judul baru, atau kirim ulang judul yang diminta perbaikan. */
    public function propose(User $student, array $data, ?UploadedFile $proposal): Thesis
    {
        if (! $student->study_program_id) {
            throw new BusinessRuleException('Akun Anda belum terhubung ke program studi. Hubungi admin prodi.');
        }

        return DB::transaction(function () use ($student, $data, $proposal) {
            $current = Thesis::where('student_id', $student->id)->latest('id')->lockForUpdate()->first();
            if ($current && $current->status !== ThesisStatus::Rejected && $current->status !== ThesisStatus::Revision) {
                throw new BusinessRuleException(match ($current->status) {
                    ThesisStatus::Submitted => 'Judul Anda masih menunggu ditinjau kaprodi.',
                    ThesisStatus::Finished => 'Tugas akhir Anda sudah selesai.',
                    default => 'Anda sudah punya tugas akhir yang berjalan.',
                });
            }

            $attrs = [
                'title' => trim($data['title']),
                'field' => $data['field'],
                'background' => trim($data['background']),
                'method' => trim((string) ($data['method'] ?? '')) ?: null,
                'status' => ThesisStatus::Submitted,
            ];
            $thesis = $current?->status === ThesisStatus::Revision
                ? tap($current)->update($attrs)
                : Thesis::create($attrs + ['student_id' => $student->id, 'study_program_id' => $student->study_program_id]);

            if ($proposal) {
                $thesis->update(['proposal_path' => $proposal->store('theses/'.$thesis->id, 'local'), 'proposal_name' => $proposal->getClientOriginalName()]);
            }

            return $thesis;
        });
    }

    /**
     * Kaprodi meninjau judul: setujui (dengan pembimbing), minta perbaikan, atau tolak.
     *
     * @param  array<int, int|string|null>  $supervisorIds  [utama, pendamping]
     */
    public function reviewTitle(Thesis $thesis, User $head, string $decision, ?string $note, array $supervisorIds = []): Thesis
    {
        $this->ensureHead($thesis, $head);
        if ($thesis->status !== ThesisStatus::Submitted) {
            throw new BusinessRuleException('Judul ini tidak sedang menunggu tinjauan.');
        }
        if (in_array($decision, ['revise', 'reject'], true) && blank($note)) {
            throw new BusinessRuleException('Tulis alasan atau arahan perbaikan untuk mahasiswa.');
        }

        return DB::transaction(function () use ($thesis, $head, $decision, $note, $supervisorIds) {
            if ($decision === 'approve') {
                $this->assignSupervisors($thesis, $supervisorIds);
            }
            $thesis->update([
                'status' => match ($decision) {
                    'approve' => ThesisStatus::Proposal,
                    'revise' => ThesisStatus::Revision,
                    'reject' => ThesisStatus::Rejected,
                    default => throw new BusinessRuleException('Keputusan tidak dikenal.'),
                },
                'review_note' => $note ?: null,
                'reviewed_by' => $head->id,
                'approved_at' => $decision === 'approve' ? now() : null,
            ]);

            return $thesis->fresh();
        });
    }

    /** Ganti pembimbing tugas akhir yang sedang berjalan. */
    public function changeSupervisors(Thesis $thesis, User $head, array $supervisorIds): void
    {
        $this->ensureHead($thesis, $head);
        if (! $thesis->status->isActive()) {
            throw new BusinessRuleException('Pembimbing hanya bisa diganti saat tugas akhir berjalan.');
        }
        DB::transaction(fn () => $this->assignSupervisors($thesis, $supervisorIds));
    }

    /** Mahasiswa mencatat satu pertemuan bimbingan; dosen memarafnya kemudian. */
    public function addLog(Thesis $thesis, User $student, array $data, ?UploadedFile $file): SupervisionLog
    {
        if ($thesis->student_id !== $student->id) {
            throw new BusinessRuleException('Hanya mahasiswa pemilik tugas akhir yang bisa mencatat bimbingan.');
        }
        if (! $thesis->status->isActive()) {
            throw new BusinessRuleException('Kartu bimbingan dibuka setelah judul disetujui dan pembimbing ditetapkan.');
        }
        $lecturerId = (int) $data['lecturer_id'];
        if (! $thesis->supervisors()->where('users.id', $lecturerId)->exists()) {
            throw new BusinessRuleException('Pilih salah satu pembimbing Anda.');
        }
        $date = Carbon::parse($data['met_on'])->startOfDay();
        if ($date->isFuture()) {
            throw new BusinessRuleException('Tanggal bimbingan tidak boleh di masa depan.');
        }
        if ($date->lt($thesis->approved_at->copy()->startOfDay())) {
            throw new BusinessRuleException('Tanggal bimbingan sebelum judul disetujui ('.$thesis->approved_at->format('d/m/Y').').');
        }
        if ($thesis->logs()->where('lecturer_id', $lecturerId)->whereDate('met_on', $date)->where('status', '!=', 'rejected')->exists()) {
            throw new BusinessRuleException('Bimbingan dengan dosen ini pada tanggal tersebut sudah tercatat.');
        }

        $log = $thesis->logs()->create([
            'lecturer_id' => $lecturerId,
            'met_on' => $date->toDateString(),
            'mode' => $data['mode'] ?? 'luring',
            'topic' => trim($data['topic']),
            'student_notes' => trim($data['student_notes']),
            'status' => 'pending',
        ]);
        if ($file) {
            $log->update(['file_path' => $file->store('theses/'.$thesis->id.'/logs', 'local'), 'file_name' => $file->getClientOriginalName()]);
        }

        return $log;
    }

    public function reviewLog(SupervisionLog $log, User $lecturer, bool $approve, ?string $notes): SupervisionLog
    {
        if ($log->lecturer_id !== $lecturer->id) {
            throw new BusinessRuleException('Hanya dosen yang ditemui yang bisa memaraf catatan ini.');
        }
        if ($log->status !== 'pending') {
            throw new BusinessRuleException('Catatan ini sudah diparaf.');
        }
        if (! $approve && blank($notes)) {
            throw new BusinessRuleException('Tulis alasan penolakan agar mahasiswa bisa memperbaiki catatannya.');
        }
        $log->update(['status' => $approve ? 'approved' : 'rejected', 'lecturer_notes' => $notes ?: null, 'reviewed_at' => now()]);

        return $log;
    }

    /** Daftar seminar proposal atau sidang, sesuai tahap tugas akhir. */
    public function requestExam(Thesis $thesis, User $student, ?string $note, UploadedFile $draft): ThesisExam
    {
        $thesis->refresh();
        if ($thesis->student_id !== $student->id) {
            throw new BusinessRuleException('Hanya mahasiswa pemilik tugas akhir yang bisa mendaftar ujian.');
        }
        $kind = $thesis->nextExamKind() ?? throw new BusinessRuleException('Tahap tugas akhir ini tidak memerlukan ujian.');
        if ($thesis->hasOpenExam()) {
            throw new BusinessRuleException('Pendaftaran ujian sebelumnya masih diproses.');
        }
        $count = $thesis->approvedLogCount();
        if ($count < $kind->minimumLogs()) {
            throw new BusinessRuleException(sprintf('%s mensyaratkan minimal %d bimbingan disetujui; Anda baru %d.', $kind->label(), $kind->minimumLogs(), $count));
        }
        if ($kind === ExamKind::Defense) {
            foreach ($thesis->supervisors as $sup) {
                if (! $thesis->logs()->where('lecturer_id', $sup->id)->where('status', 'approved')->exists()) {
                    throw new BusinessRuleException('Belum ada bimbingan disetujui dengan '.$sup->name.'. Sidang memerlukan bimbingan dari setiap pembimbing.');
                }
            }
        }

        $exam = $thesis->exams()->create(['kind' => $kind, 'status' => ExamStatus::Requested, 'request_note' => $note ?: null]);
        $exam->update(['draft_path' => $draft->store('theses/'.$thesis->id.'/exams', 'local'), 'draft_name' => $draft->getClientOriginalName()]);

        return $exam;
    }

    /**
     * Kaprodi menjadwalkan ujian dan menetapkan penguji. Pembimbing otomatis ikut sebagai penguji.
     *
     * @param  array<int, int|string>  $examinerIds  penguji (bukan pembimbing); yang pertama menjadi ketua
     */
    public function schedule(ThesisExam $exam, User $head, CarbonInterface $at, string $room, array $examinerIds): ThesisExam
    {
        $thesis = $exam->thesis;
        $this->ensureHead($thesis, $head);
        if (! in_array($exam->status, [ExamStatus::Requested, ExamStatus::Scheduled], true)) {
            throw new BusinessRuleException('Ujian ini sudah selesai atau ditolak.');
        }
        if ($at->isPast()) {
            throw new BusinessRuleException('Jadwal ujian harus di masa depan.');
        }
        $examinerIds = array_values(array_unique(array_filter(array_map('intval', $examinerIds))));
        $supervisorIds = $thesis->supervisors->pluck('id')->all();
        if ($examinerIds === []) {
            throw new BusinessRuleException('Tetapkan minimal satu dosen penguji.');
        }
        if (array_intersect($examinerIds, $supervisorIds)) {
            throw new BusinessRuleException('Pembimbing sudah otomatis ikut menguji; pilih penguji selain pembimbing.');
        }
        $lecturers = User::role(['dosen', 'kaprodi'])->whereIn('id', $examinerIds)->pluck('name', 'id');
        if ($lecturers->count() !== count($examinerIds)) {
            throw new BusinessRuleException('Penguji harus dosen yang terdaftar.');
        }

        $end = $at->copy()->addMinutes((int) config('kampus.exam_minutes'));
        $everyone = array_merge($examinerIds, $supervisorIds);

        return DB::transaction(function () use ($exam, $at, $end, $room, $examinerIds, $supervisorIds, $everyone) {
            $clashes = ThesisExam::where('status', ExamStatus::Scheduled->value)->where('id', '!=', $exam->id)
                ->where('scheduled_at', '<', $end)->where('scheduled_at', '>', $at->copy()->subMinutes((int) config('kampus.exam_minutes')))
                ->with('examiners.lecturer', 'thesis.student')->lockForUpdate()->get();
            foreach ($clashes as $other) {
                if (strcasecmp(trim($other->room), trim($room)) === 0) {
                    throw new BusinessRuleException('Ruang '.$room.' sudah dipakai '.$other->kind->label().' '.$other->thesis->student->name.' pukul '.$other->scheduled_at->format('H:i').'.');
                }
                $busy = $other->examiners->firstWhere(fn ($e) => in_array($e->lecturer_id, $everyone, true));
                if ($busy) {
                    throw new BusinessRuleException($busy->lecturer->name.' sudah menguji '.$other->thesis->student->name.' pukul '.$other->scheduled_at->format('H:i').' di waktu yang sama.');
                }
            }

            $exam->examiners()->delete();
            foreach ($examinerIds as $i => $id) {
                $exam->examiners()->create(['lecturer_id' => $id, 'role' => $i === 0 ? 'ketua' : 'penguji']);
            }
            foreach ($supervisorIds as $id) {
                $exam->examiners()->create(['lecturer_id' => $id, 'role' => 'pembimbing']);
            }
            $exam->update(['status' => ExamStatus::Scheduled, 'scheduled_at' => $at, 'room' => trim($room)]);

            return $exam->fresh('examiners');
        });
    }

    public function rejectExam(ThesisExam $exam, User $head, string $note): void
    {
        $this->ensureHead($exam->thesis, $head);
        if ($exam->status !== ExamStatus::Requested) {
            throw new BusinessRuleException('Hanya pendaftaran yang belum dijadwalkan yang bisa ditolak.');
        }
        if (blank($note)) {
            throw new BusinessRuleException('Tulis alasan penolakan.');
        }
        $exam->update(['status' => ExamStatus::Rejected, 'result_note' => $note]);
    }

    public function score(ThesisExam $exam, User $lecturer, float $score, ?string $notes): ExamExaminer
    {
        if ($exam->status !== ExamStatus::Scheduled) {
            throw new BusinessRuleException('Nilai hanya bisa diisi untuk ujian yang terjadwal dan belum ditetapkan.');
        }
        if ($exam->scheduled_at->isFuture()) {
            throw new BusinessRuleException('Nilai bisa diisi setelah ujian dimulai ('.$exam->scheduled_at->format('d/m/Y H:i').').');
        }
        if ($score < 0 || $score > 100) {
            throw new BusinessRuleException('Nilai harus antara 0 dan 100.');
        }
        $row = $exam->examinerFor($lecturer) ?? throw new BusinessRuleException('Anda tidak terdaftar sebagai penguji ujian ini.');
        $row->update(['score' => round($score, 2), 'notes' => $notes ?: null, 'scored_at' => now()]);

        return $row;
    }

    /** Tetapkan hasil ujian dari rata-rata nilai semua penguji. */
    public function finalize(ThesisExam $exam, User $by, bool $needsRevision, ?string $note): ThesisExam
    {
        $thesis = $exam->thesis;
        $isChair = $exam->examiners()->where('lecturer_id', $by->id)->where('role', 'ketua')->exists();
        if (! $isChair) {
            $this->ensureHead($thesis, $by);
        }
        if ($exam->status !== ExamStatus::Scheduled) {
            throw new BusinessRuleException('Ujian ini tidak sedang menunggu penetapan.');
        }
        if (! $exam->allScored()) {
            $waiting = $exam->examiners()->whereNull('scored_at')->with('lecturer')->get()->pluck('lecturer.name')->implode(', ');
            throw new BusinessRuleException('Masih menunggu nilai dari: '.$waiting.'.');
        }

        return DB::transaction(function () use ($exam, $thesis, $needsRevision, $note) {
            $avg = round((float) $exam->examiners()->avg('score'), 2);
            $result = $avg < (float) config('kampus.pass_score') ? ExamResult::Failed : ($needsRevision ? ExamResult::PassedWithRevision : ExamResult::Passed);
            $exam->update([
                'status' => ExamStatus::Finished,
                'score' => $avg,
                'result' => $result,
                'result_note' => $note ?: null,
                'finalized_at' => now(),
                'minutes_number' => $this->minutesNumber($exam),
            ]);

            if ($result->passed()) {
                if ($exam->kind === ExamKind::Seminar) {
                    $thesis->update(['status' => ThesisStatus::Research]);
                } else {
                    $thesis->update([
                        'status' => ThesisStatus::Finished,
                        'final_score' => $avg,
                        'final_letter' => Thesis::letterFor($avg),
                        'final_path' => $exam->draft_path,
                        'final_name' => $exam->draft_name,
                        'finished_at' => now(),
                    ]);
                }
            }

            return $exam->fresh();
        });
    }

    /** Dosen yang masih punya sisa kuota bimbingan, untuk pilihan pembimbing. */
    public function lecturerOptions(?int $studyProgramId = null)
    {
        return User::role(['dosen', 'kaprodi'])->where('is_active', true)
            ->when($studyProgramId, fn ($q) => $q->orderByRaw('case when study_program_id = ? then 0 else 1 end', [$studyProgramId]))
            ->orderBy('name')->get()
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'expertise' => $u->expertise, 'load' => $u->activeSupervisionCount(), 'quota' => $u->quota()]);
    }

    private function assignSupervisors(Thesis $thesis, array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) {
            throw new BusinessRuleException('Pilih pembimbing utama.');
        }
        if (count($ids) > 2) {
            throw new BusinessRuleException('Maksimal dua pembimbing.');
        }
        if (count($ids) !== count(array_unique($ids))) {
            throw new BusinessRuleException('Pembimbing utama dan pendamping harus dosen yang berbeda.');
        }
        if (in_array($thesis->student_id, $ids, true)) {
            throw new BusinessRuleException('Mahasiswa tidak bisa menjadi pembimbing.');
        }
        $current = $thesis->supervisors()->pluck('users.id')->all();
        foreach ($ids as $id) {
            $lecturer = User::role(['dosen', 'kaprodi'])->lockForUpdate()->find($id)
                ?? throw new BusinessRuleException('Pembimbing harus dosen yang terdaftar.');
            if (! in_array($id, $current, true) && $lecturer->activeSupervisionCount() >= $lecturer->quota()) {
                throw new BusinessRuleException($lecturer->name.' sudah membimbing '.$lecturer->quota().' mahasiswa (kuota penuh).');
            }
        }
        $thesis->supervisors()->detach();
        foreach ($ids as $i => $id) {
            $thesis->supervisors()->attach($id, ['position' => $i + 1]);
        }
    }

    private function ensureHead(Thesis $thesis, User $user): void
    {
        if (! $user->can('theses.manage') && ! $thesis->isHeadOf($user)) {
            throw new BusinessRuleException('Hanya kaprodi '.$thesis->studyProgram->name.' yang berwenang.');
        }
    }

    private function minutesNumber(ThesisExam $exam): string
    {
        $year = now()->year;
        $code = $exam->kind === ExamKind::Seminar ? 'BA-SEM' : 'BA-SID';
        $seq = ThesisExam::whereNotNull('minutes_number')->where('kind', $exam->kind->value)->whereYear('finalized_at', $year)->count() + 1;
        $roman = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month];

        return sprintf('%03d/%s/%s/%s/%d', $seq, $code, $exam->thesis->studyProgram->code, $roman, $year);
    }
}
