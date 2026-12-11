<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamExaminer extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['score' => 'float', 'scored_at' => 'datetime'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(ThesisExam::class, 'thesis_exam_id');
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function roleLabel(): string
    {
        return ThesisExam::ROLES[$this->role] ?? $this->role;
    }
}
