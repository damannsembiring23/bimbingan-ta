<?php

namespace App\Enums;

enum ExamResult: string
{
    use HasLabel;

    case Passed = 'passed';
    case PassedWithRevision = 'revision';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Lulus',
            self::PassedWithRevision => 'Lulus dengan revisi',
            self::Failed => 'Tidak lulus',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Passed => 'bg-emerald-100 text-emerald-800',
            self::PassedWithRevision => 'bg-teal-100 text-teal-800',
            self::Failed => 'bg-rose-100 text-rose-700',
        };
    }

    public function passed(): bool
    {
        return $this !== self::Failed;
    }
}
