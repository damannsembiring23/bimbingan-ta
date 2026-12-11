<?php

namespace App\Livewire\Head;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\User;
use Livewire\Component;

/** Beban bimbingan dosen dibanding kuota; pengelola bisa mengubah kuota dan bidang keahlian. */
class Lecturers extends Component
{
    use HandlesBusinessRules;

    public ?int $editId = null;

    public array $edit = ['quota' => '', 'expertise' => ''];

    public function startEdit(int $id): void
    {
        $this->authorizePermission('theses.manage');
        $u = User::role(['dosen', 'kaprodi'])->findOrFail($id);
        $this->editId = $u->id;
        $this->edit = ['quota' => (string) $u->quota(), 'expertise' => (string) $u->expertise];
    }

    public function save(): void
    {
        $this->authorizePermission('theses.manage');
        $this->validate(['edit.quota' => ['required', 'integer', 'between:0,30'], 'edit.expertise' => ['nullable', 'string', 'max:150']], [], ['edit.quota' => 'kuota', 'edit.expertise' => 'keahlian']);
        User::role(['dosen', 'kaprodi'])->findOrFail($this->editId)->update(['supervision_quota' => (int) $this->edit['quota'], 'expertise' => $this->edit['expertise'] ?: null]);
        $this->editId = null;
        $this->dispatch('notify', message: 'Data dosen disimpan.');
    }

    public function render()
    {
        $lecturers = User::role(['dosen', 'kaprodi'])->with('studyProgram')->orderBy('name')->get()->map(function (User $u) {
            $u->load_active = $u->activeSupervisionCount();
            $u->examining = \App\Models\ExamExaminer::where('lecturer_id', $u->id)->whereHas('exam', fn ($q) => $q->where('status', 'scheduled'))->count();

            return $u;
        });

        return view('livewire.head.lecturers', ['lecturers' => $lecturers, 'canEdit' => auth()->user()->can('theses.manage')])
            ->layout('components.layouts.app')->title('Beban dosen');
    }
}
