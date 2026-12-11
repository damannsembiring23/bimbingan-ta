<?php

namespace App\Livewire\Master;

use App\Livewire\Core\ResourceManager;
use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Validation\Rule;

class StudyProgramManager extends ResourceManager
{
    protected function model(): string
    {
        return StudyProgram::class;
    }

    protected function heading(): string
    {
        return 'Program Studi';
    }

    protected function subheading(): ?string
    {
        return 'Daftar program studi kampus. Deskripsi tampil di website.';
    }

    protected function relations(): array
    {
        return ['faculty'];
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
            'name' => ['label' => 'Program studi'],
            'degree' => ['label' => 'Jenjang'],
            'faculty.code' => ['label' => 'Fakultas'],
            'head_name' => ['label' => 'Kaprodi'],
            'accreditation' => ['label' => 'Akreditasi'],
            'is_active' => ['label' => 'Status', 'format' => 'bool'],
        ];
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Kode prodi', 'rules' => ['required', 'regex:/^[0-9A-Z]{2,10}$/', Rule::unique('study_programs', 'code')->ignore($this->editingId)], 'hint' => 'Mis. 57201 (kode PDDikti). Angka/huruf besar, tanpa spasi.'],
            'name' => ['label' => 'Nama program studi', 'rules' => ['required', 'string', 'max:150']],
            'faculty_id' => ['label' => 'Fakultas', 'type' => 'select', 'options' => Faculty::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['required', 'exists:faculties,id']],
            'degree' => ['label' => 'Jenjang', 'type' => 'select', 'options' => ['D3' => 'D3', 'D4' => 'D4', 'S1' => 'S1', 'S2' => 'S2'], 'default' => 'S1', 'rules' => ['required', 'in:D3,D4,S1,S2']],
            'head_name' => ['label' => 'Ketua program studi', 'rules' => ['nullable', 'string', 'max:150']],
            'accreditation' => ['label' => 'Akreditasi', 'rules' => ['nullable', 'string', 'max:30']],
            'description' => ['label' => 'Deskripsi (website)', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
            'is_active' => ['label' => 'Aktif', 'type' => 'checkbox', 'default' => true, 'rules' => ['boolean']],
        ];
    }
}
