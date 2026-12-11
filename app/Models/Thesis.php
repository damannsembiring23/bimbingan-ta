<?php

namespace App\Models;

use App\Enums\ExamKind;
use App\Enums\ExamStatus;
use App\Enums\ThesisStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Thesis extends Model
{
    protected $table = 'theses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ThesisStatus::class,
            'approved_at' => 'datetime',
            'finished_at' => 'datetime',
            'final_score' => 'float',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Pembimbing berurutan: posisi 1 = pembimbing utama, 2 = pendamping. */
    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'thesis_supervisors', 'thesis_id', 'lecturer_id')
            ->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SupervisionLog::class)->orderByDesc('met_on')->orderByDesc('id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(ThesisExam::class)->orderBy('id');
    }

    public function approvedLogCount(): int
    {
        return $this->logs()->where('status', 'approved')->count();
    }

    public function isSupervisor(User $user): bool
    {
        return $this->supervisors()->where('users.id', $user->id)->exists();
    }

    public function isExaminer(User $user): bool
    {
        return ExamExaminer::where('lecturer_id', $user->id)->whereIn('thesis_exam_id', $this->exams()->select('id'))->exists();
    }

    public function isHeadOf(User $user): bool
    {
        return $user->can('theses.review') && (int) $user->study_program_id === (int) $this->study_program_id;
    }

    public function canView(User $user): bool
    {
        return $user->id === $this->student_id
            || $user->can('theses.manage')
            || $this->isHeadOf($user)
            || $this->isSupervisor($user)
            || $this->isExaminer($user);
    }

    /** Ujian terakhir untuk jenis tertentu (bisa null). */
    public function latestExam(ExamKind $kind): ?ThesisExam
    {
        return $this->exams()->where('kind', $kind->value)->reorder()->latest('id')->first();
    }

    public function hasOpenExam(): bool
    {
        return $this->exams()->whereIn('status', [ExamStatus::Requested->value, ExamStatus::Scheduled->value])->exists();
    }

    /** Ujian yang sesuai tahap sekarang: seminar saat proposal, sidang saat penelitian. */
    public function nextExamKind(): ?ExamKind
    {
        return match ($this->status) {
            ThesisStatus::Proposal => ExamKind::Seminar,
            ThesisStatus::Research => ExamKind::Defense,
            default => null,
        };
    }

    public static function letterFor(float $score): string
    {
        return match (true) {
            $score >= 85 => 'A',
            $score >= 80 => 'A-',
            $score >= 75 => 'B+',
            $score >= 70 => 'B',
            $score >= 65 => 'C+',
            $score >= 60 => 'C',
            $score >= 50 => 'D',
            default => 'E',
        };
    }
}
