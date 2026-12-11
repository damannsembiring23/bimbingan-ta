<?php

namespace App\Support;

use App\Models\Thesis;
use App\Models\User;
use Illuminate\Support\Collection;

/** Ctrl K: cari tugas akhir berdasarkan nama, NIM, atau judul (sesuai hak akses). */
class AppSearch
{
    public static function label(): string
    {
        return 'Tugas akhir';
    }

    public static function placeholder(): string
    {
        return 'Cari menu, mahasiswa, atau judul…';
    }

    /** @return Collection<int, array{label: string, sub: string, url: string}> */
    public static function search(User $user, string $term): Collection
    {
        if (! $user->can('thesis.supervise') && ! $user->can('theses.review') && ! $user->can('theses.manage')) {
            return collect();
        }

        return Thesis::with('student')
            ->when(! $user->can('theses.manage'), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('supervisors', fn ($s) => $s->where('users.id', $user->id))
                ->when($user->can('theses.review'), fn ($o) => $o->orWhere('study_program_id', $user->study_program_id ?? 0))))
            ->where(fn ($q) => $q->whereLike('title', '%'.$term.'%')
                ->orWhereHas('student', fn ($s) => $s->whereLike('name', '%'.$term.'%')->orWhereLike('identity_number', $term.'%')))
            ->take(8)->get()
            ->map(fn (Thesis $t) => ['label' => $t->student->name, 'sub' => \Illuminate\Support\Str::limit($t->title, 70), 'url' => route('theses.show', $t)]);
    }
}
