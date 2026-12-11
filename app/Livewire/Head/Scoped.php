<?php

namespace App\Livewire\Head;

use Illuminate\Database\Eloquent\Builder;

/** Kaprodi hanya melihat prodinya; pengelola (theses.manage) melihat semua prodi. */
trait Scoped
{
    protected function scoped(Builder $query, string $column = 'study_program_id'): Builder
    {
        $user = auth()->user();

        return $user->can('theses.manage') ? $query : $query->where($column, $user->study_program_id ?? 0);
    }
}
