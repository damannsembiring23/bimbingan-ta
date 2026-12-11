<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisionLog extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['pending' => 'Menunggu paraf', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    public const COLORS = ['pending' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-700'];

    protected function casts(): array
    {
        return ['met_on' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function thesis(): BelongsTo
    {
        return $this->belongsTo(Thesis::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::COLORS[$this->status] ?? 'bg-slate-100 text-slate-700';
    }
}
