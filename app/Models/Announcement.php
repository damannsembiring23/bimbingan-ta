<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Announcement extends Model
{
    use Auditable;

    public const CATEGORIES = ['akademik' => 'Akademik', 'keuangan' => 'Keuangan', 'umum' => 'Umum'];

    protected $fillable = ['title', 'slug', 'category', 'body', 'is_published', 'published_at', 'author_id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Announcement $a) {
            if (blank($a->slug)) {
                $base = Str::slug($a->title) ?: 'pengumuman';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $a->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $a->slug = $slug;
            }
            if ($a->is_published && ! $a->published_at) {
                $a->published_at = now();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', now());
    }
}
