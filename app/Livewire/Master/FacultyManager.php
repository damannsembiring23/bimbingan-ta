<?php

namespace App\Livewire\Master;

use App\Livewire\Core\ResourceManager;
use App\Models\Faculty;
use Illuminate\Validation\Rule;

class FacultyManager extends ResourceManager
{
    protected function model(): string
    {
        return Faculty::class;
    }

    protected function heading(): string
    {
        return 'Fakultas';
    }

    protected function searchable(): array
    {
        return ['code', 'name'];
    }

    protected function defaultSort(): string
    {
        return 'code';
    }

    protected function columns(): array
    {
        return [
            'code' => ['label' => 'Kode'],
            'name' => ['label' => 'Nama fakultas'],
            'dean_name' => ['label' => 'Dekan'],
        ];
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Kode', 'rules' => ['required', 'string', 'max:10', Rule::unique('faculties', 'code')->ignore($this->editingId)], 'hint' => 'Singkatan, mis. FTIK.'],
            'name' => ['label' => 'Nama fakultas', 'rules' => ['required', 'string', 'max:150']],
            'dean_name' => ['label' => 'Nama dekan', 'rules' => ['nullable', 'string', 'max:150'], 'span' => 2],
        ];
    }

    protected function beforeSave(array $data): array
    {
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
