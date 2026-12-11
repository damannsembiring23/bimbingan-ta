<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name', 'email', 'password', 'is_active', 'identity_number', 'study_program_id', 'supervision_quota', 'expertise',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    /** @var array<int, string> */
    protected array $auditExclude = ['last_login_at'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! is_null($this->two_factor_secret) && ! is_null($this->two_factor_confirmed_at);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    public function studyProgram(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /** Tugas akhir milik mahasiswa ini (yang terbaru). */
    public function thesis(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Thesis::class, 'student_id')->latestOfMany();
    }

    /** Tugas akhir yang dibimbing dosen ini. */
    public function supervising(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Thesis::class, 'thesis_supervisors', 'lecturer_id', 'thesis_id')->withPivot('position');
    }

    /** Jumlah bimbingan aktif (belum lulus) — dibandingkan dengan kuota. */
    public function activeSupervisionCount(): int
    {
        return $this->supervising()->whereIn('theses.status', ['proposal', 'research'])->count();
    }

    public function quota(): int
    {
        return $this->supervision_quota ?? (int) config('kampus.default_quota');
    }
}
