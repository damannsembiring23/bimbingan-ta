<?php

namespace App\Livewire\Student;

use App\Enums\ThesisStatus;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Thesis;
use App\Services\ThesisService;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mahasiswa: ajukan judul. Bila tugas akhir sudah berjalan, langsung ke halamannya. */
class MyThesis extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public array $form = ['title' => '', 'field' => '', 'background' => '', 'method' => ''];

    public $proposal = null;

    public ?Thesis $current = null;

    public function mount()
    {
        $this->current = Thesis::where('student_id', auth()->id())->latest('id')->first();
        if ($this->current && ! in_array($this->current->status, [ThesisStatus::Revision, ThesisStatus::Rejected], true)) {
            return $this->redirectRoute('theses.show', $this->current, navigate: true);
        }
        if ($this->current?->status === ThesisStatus::Revision) {
            $this->form = $this->current->only(['title', 'field', 'background']) + ['method' => (string) $this->current->method];
        }
    }

    public function submit(ThesisService $service)
    {
        $this->validate([
            'form.title' => ['required', 'string', 'min:15', 'max:300'],
            'form.field' => ['required', 'in:'.implode(',', config('kampus.fields'))],
            'form.background' => ['required', 'string', 'min:100', 'max:5000'],
            'form.method' => ['nullable', 'string', 'max:3000'],
            'proposal' => ['nullable', 'file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf,doc,docx'],
        ], [], ['form.title' => 'judul', 'form.field' => 'bidang', 'form.background' => 'latar belakang', 'form.method' => 'metode', 'proposal' => 'draf proposal']);

        $thesis = $this->attempt(fn () => $service->propose(auth()->user(), $this->form, $this->proposal), 'Judul terkirim ke kaprodi.');
        if ($thesis) {
            return $this->redirectRoute('theses.show', $thesis, navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.student.my-thesis')->layout('components.layouts.app')->title('Ajukan judul');
    }
}
