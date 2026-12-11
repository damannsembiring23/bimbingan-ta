<?php

namespace App\Enums;

enum ExamKind: string
{
    use HasLabel;

    case Seminar = 'seminar';
    case Defense = 'defense';

    public function label(): string
    {
        return match ($this) {
            self::Seminar => 'Seminar proposal',
            self::Defense => 'Sidang akhir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Seminar => 'bg-sky-100 text-sky-800',
            self::Defense => 'bg-violet-100 text-violet-800',
        };
    }

    /** Minimal jumlah bimbingan disetujui sebelum boleh mendaftar. */
    public function minimumLogs(): int
    {
        return (int) config($this === self::Seminar ? 'kampus.min_logs_seminar' : 'kampus.min_logs_defense');
    }
}
