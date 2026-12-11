<?php

namespace App\Livewire\Lecturer;

use App\Models\ThesisExam;
use Livewire\Component;

/** Dosen: jadwal menguji seminar dan sidang, serta nilai yang belum diisi. */
class Examining extends Component
{
    public function render()
    {
        $user = auth()->user();
        $base = ThesisExam::with(['thesis.student', 'thesis.studyProgram', 'examiners'])
            ->whereHas('examiners', fn ($q) => $q->where('lecturer_id', $user->id));

        return view('livewire.lecturer.examining', [
            'toScore' => (clone $base)->where('status', 'scheduled')->where('scheduled_at', '<=', now())
                ->whereHas('examiners', fn ($q) => $q->where('lecturer_id', $user->id)->whereNull('scored_at'))->orderBy('scheduled_at')->get(),
            'upcoming' => (clone $base)->where('status', 'scheduled')->where('scheduled_at', '>', now())->orderBy('scheduled_at')->get(),
            'done' => (clone $base)->where('status', 'finished')->orderByDesc('scheduled_at')->take(20)->get(),
            'me' => $user->id,
        ])->layout('components.layouts.app')->title('Jadwal menguji');
    }
}
