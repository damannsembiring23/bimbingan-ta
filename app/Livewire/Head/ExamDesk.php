<?php

namespace App\Livewire\Head;

use App\Models\ThesisExam;
use Livewire\Component;

/** Kaprodi: pendaftaran ujian yang perlu dijadwalkan, jadwal mendatang, dan hasil yang belum ditetapkan. */
class ExamDesk extends Component
{
    use Scoped;

    public function render()
    {
        $q = fn () => ThesisExam::with(['thesis.student', 'examiners.lecturer'])
            ->whereHas('thesis', fn ($t) => $this->scoped($t));

        return view('livewire.head.exam-desk', [
            'requested' => $q()->where('status', 'requested')->orderBy('created_at')->get(),
            'awaiting' => $q()->where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('scheduled_at')->get(),
            'upcoming' => $q()->where('status', 'scheduled')->where('scheduled_at', '>', now())->orderBy('scheduled_at')->get(),
        ])->layout('components.layouts.app')->title('Seminar & sidang');
    }
}
