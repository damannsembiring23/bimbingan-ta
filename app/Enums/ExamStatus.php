<?php

namespace App\Enums;

enum ExamStatus: string
{
    use HasLabel;

    case Requested = 'requested';
    case Scheduled = 'scheduled';
    case Finished = 'finished';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu dijadwalkan',
            self::Scheduled => 'Terjadwal',
            self::Finished => 'Selesai',
            self::Rejected => 'Pendaftaran ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'bg-amber-100 text-amber-800',
            self::Scheduled => 'bg-indigo-100 text-indigo-800',
            self::Finished => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-700',
        };
    }
}
