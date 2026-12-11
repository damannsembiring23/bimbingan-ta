<?php

namespace App\Models;

use App\Enums\ExamKind;
use App\Enums\ExamResult;
use App\Enums\ExamStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThesisExam extends Model
{
    protected $guarded = ['id'];

    public const ROLES = ['ketua' => 'Ketua penguji', 'penguji' => 'Penguji', 'pembimbing' => 'Pembimbing'];

    protected function casts(): array
    {
        return [
            'kind' => ExamKind::class,
            'status' => ExamStatus::class,
            'result' => ExamResult::class,
            'scheduled_at' => 'datetime',
            'finalized_at' => 'datetime',
            'score' => 'float',
        ];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    public function examiners(): HasMany
    {
        return $this->hasMany(ExamExaminer::class)->orderByRaw("case role when 'ketua' then 1 when 'penguji' then 2 else 3 end")->orderBy('id');
    }

    public function examinerFor(User $user): ?ExamExaminer
    {
        return $this->examiners()->where('lecturer_id', $user->id)->first();
    }

    public function allScored(): bool
    {
        return $this->examiners()->count() > 0 && ! $this->examiners()->whereNull('scored_at')->exists();
    }

    /** Jam selesai ujian (dipakai untuk cek bentrok). */
    public function endsAt(): ?\Carbon\CarbonInterface
    {
        return $this->scheduled_at?->copy()->addMinutes((int) config('kampus.exam_minutes'));
    }
}
