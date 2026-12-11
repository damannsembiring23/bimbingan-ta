<?php

namespace App\Livewire\Lecturer;

use App\Models\SupervisionLog;
use App\Models\Thesis;
use Livewire\Component;

/** Dosen: mahasiswa bimbingan dan catatan yang menunggu paraf. */
class Supervisees extends Component
{
    public string $filter = 'aktif';

    public function render()
    {
        $user = auth()->user();
        $theses = Thesis::with(['student', 'studyProgram'])
            ->whereHas('supervisors', fn ($q) => $q->where('users.id', $user->id))
            ->when($this->filter === 'aktif', fn ($q) => $q->whereIn('status', ['proposal', 'research']))
            ->when($this->filter === 'lulus', fn ($q) => $q->where('status', 'finished'))
            ->withCount(['logs as approved_logs' => fn ($q) => $q->where('status', 'approved'), 'logs as pending_logs' => fn ($q) => $q->where('status', 'pending')->where('lecturer_id', $user->id)])
            ->withMax('logs as last_met', 'met_on')
            ->orderByDesc('pending_logs')->orderBy('id')->get();

        return view('livewire.lecturer.supervisees', [
            'theses' => $theses,
            'pending' => SupervisionLog::with('thesis.student')->where('lecturer_id', $user->id)->where('status', 'pending')->orderBy('met_on')->get(),
            'load' => $user->activeSupervisionCount(),
            'quota' => $user->quota(),
        ])->layout('components.layouts.app')->title('Mahasiswa bimbingan');
    }
}
