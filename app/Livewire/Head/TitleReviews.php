<?php

namespace App\Livewire\Head;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Thesis;
use App\Services\ThesisService;
use Livewire\Component;

/** Kaprodi: tinjau judul yang diajukan dan tetapkan pembimbing. */
class TitleReviews extends Component
{
    use HandlesBusinessRules, Scoped;

    public ?int $reviewId = null;

    public string $decision = 'approve';

    public string $note = '';

    public array $supervisorIds = ['', ''];

    public function open(int $id): void
    {
        $this->reviewId = $this->scoped(Thesis::query())->findOrFail($id)->id;
        $this->reset('decision', 'note', 'supervisorIds');
    }

    public function decide(ThesisService $service): void
    {
        $thesis = $this->scoped(Thesis::query())->findOrFail($this->reviewId);
        $msg = ['approve' => 'Judul disetujui dan pembimbing ditetapkan.', 'revise' => 'Mahasiswa diminta memperbaiki judul.', 'reject' => 'Judul ditolak.'][$this->decision] ?? null;
        if ($this->attempt(fn () => $service->reviewTitle($thesis, auth()->user(), $this->decision, $this->note, $this->supervisorIds), $msg)) {
            $this->reviewId = null;
        }
    }

    public function render(ThesisService $service)
    {
        $reviewing = $this->reviewId ? Thesis::with('student', 'studyProgram')->find($this->reviewId) : null;

        return view('livewire.head.title-reviews', [
            'pending' => $this->scoped(Thesis::with('student', 'studyProgram'))->where('status', 'submitted')->orderBy('updated_at')->get(),
            'recent' => $this->scoped(Thesis::with('student', 'reviewer'))->whereNotNull('reviewed_by')->latest('updated_at')->take(8)->get(),
            'reviewing' => $reviewing,
            'lecturers' => $reviewing ? $service->lecturerOptions($reviewing->study_program_id) : collect(),
            'similar' => $reviewing ? Thesis::with('student')->where('id', '!=', $reviewing->id)->where('field', $reviewing->field)
                ->whereNotIn('status', ['rejected'])->latest('id')->take(5)->get() : collect(),
        ])->layout('components.layouts.app')->title('Pengajuan judul');
    }
}
