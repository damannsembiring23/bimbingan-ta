<?php

namespace App\Livewire\Head;

use App\Enums\ThesisStatus;
use App\Models\StudyProgram;
use App\Models\Thesis;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Rekap seluruh tugas akhir: filter, dan ekspor Excel. */
class ThesisIndex extends Component
{
    use Scoped, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $field = '';

    #[Url]
    public string $prodi = '';

    public function updating(): void
    {
        $this->resetPage();
    }

    public function query()
    {
        return $this->scoped(Thesis::with(['student', 'studyProgram', 'supervisors']))
            ->withCount(['logs as approved_logs' => fn ($q) => $q->where('status', 'approved')])
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('title', '%'.$this->search.'%')
                ->orWhereHas('student', fn ($s) => $s->whereLike('name', '%'.$this->search.'%')->orWhereLike('identity_number', $this->search.'%'))))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->field !== '', fn ($q) => $q->where('field', $this->field))
            ->when($this->prodi !== '' && auth()->user()->can('theses.manage'), fn ($q) => $q->where('study_program_id', $this->prodi));
    }

    public function render()
    {
        $counts = $this->scoped(Thesis::query())->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.head.thesis-index', [
            'rows' => $this->query()->latest('updated_at')->paginate(20),
            'counts' => $counts,
            'statuses' => ThesisStatus::options(),
            'programs' => auth()->user()->can('theses.manage') ? StudyProgram::orderBy('name')->pluck('name', 'id') : collect(),
            'exportUrl' => route('theses.export', array_filter(['q' => $this->search, 'status' => $this->status, 'field' => $this->field, 'prodi' => $this->prodi])),
        ])->layout('components.layouts.app')->title('Rekap tugas akhir');
    }
}
