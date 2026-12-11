<?php

namespace App\Enums;

enum ThesisStatus: string
{
    use HasLabel;

    case Submitted = 'submitted';
    case Revision = 'revision';
    case Rejected = 'rejected';
    case Proposal = 'proposal';
    case Research = 'research';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Judul diajukan',
            self::Revision => 'Judul perlu diperbaiki',
            self::Rejected => 'Judul ditolak',
            self::Proposal => 'Penyusunan proposal',
            self::Research => 'Penelitian & penulisan',
            self::Finished => 'Lulus sidang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'bg-sky-100 text-sky-800',
            self::Revision => 'bg-amber-100 text-amber-800',
            self::Rejected => 'bg-rose-100 text-rose-700',
            self::Proposal => 'bg-indigo-100 text-indigo-800',
            self::Research => 'bg-violet-100 text-violet-800',
            self::Finished => 'bg-emerald-100 text-emerald-800',
        };
    }

    /** Sudah lolos persetujuan judul dan punya pembimbing. */
    public function isActive(): bool
    {
        return in_array($this, [self::Proposal, self::Research], true);
    }
}
