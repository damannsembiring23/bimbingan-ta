<?php

namespace App\Livewire\Thesis;

use App\Enums\ExamStatus;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\SupervisionLog;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Services\ThesisService;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Halaman satu tugas akhir: dipakai mahasiswa, pembimbing, penguji, dan kaprodi. */
class ThesisShow extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public Thesis $thesis;

    public ?string $openForm = null;

    public array $log = ['lecturer_id' => '', 'met_on' => '', 'mode' => 'luring', 'topic' => '', 'student_notes' => ''];

    public $logFile = null;

    /** @var array<int, string> catatan dosen per log */
    public array $logNotes = [];

    public string $examNote = '';

    public $examDraft = null;

    public ?int $examId = null;

    public array $schedule = ['date' => '', 'time' => '09:00', 'room' => '', 'chair' => '', 'examiner' => ''];

    public string $rejectNote = '';

    /** @var array<int, array{score: mixed, notes: ?string}> */
    public array $scores = [];

    public bool $needsRevision = false;

    public string $finalNote = '';

    public array $supervisorIds = ['', ''];

    public function mount(Thesis $thesis): void
    {
        abort_unless($thesis->canView(auth()->user()), 403);
        $this->thesis = $thesis;
        $this->log['met_on'] = now()->toDateString();
        $this->log['lecturer_id'] = (string) ($thesis->supervisors()->first()?->id ?? '');
        $this->supervisorIds = array_pad($thesis->supervisors()->pluck('users.id')->map(fn ($id) => (string) $id)->all(), 2, '');
        foreach ($thesis->exams as $exam) {
            if ($row = $exam->examinerFor(auth()->user())) {
                $this->scores[$exam->id] = ['score' => $row->score ?? '', 'notes' => $row->notes ?? ''];
            }
        }
    }

    public function saveLog(ThesisService $service): void
    {
        $this->validate([
            'log.lecturer_id' => ['required', 'integer'],
            'log.met_on' => ['required', 'date'],
            'log.mode' => ['required', 'in:luring,daring'],
            'log.topic' => ['required', 'string', 'max:200'],
            'log.student_notes' => ['required', 'string', 'min:20', 'max:3000'],
            'logFile' => ['nullable', 'file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf,doc,docx,zip'],
        ], [], ['log.lecturer_id' => 'dosen', 'log.met_on' => 'tanggal', 'log.topic' => 'topik', 'log.student_notes' => 'uraian bimbingan', 'logFile' => 'berkas']);

        if ($this->attempt(fn () => $service->addLog($this->thesis, auth()->user(), $this->log, $this->logFile), 'Catatan bimbingan terkirim. Menunggu paraf dosen.')) {
            $this->reset('logFile', 'openForm');
            $this->log['topic'] = $this->log['student_notes'] = '';
        }
    }

    public function reviewLog(int $logId, bool $approve, ThesisService $service): void
    {
        $log = SupervisionLog::where('thesis_id', $this->thesis->id)->findOrFail($logId);
        $this->attempt(fn () => $service->reviewLog($log, auth()->user(), $approve, $this->logNotes[$logId] ?? null), $approve ? 'Bimbingan disetujui.' : 'Catatan dikembalikan ke mahasiswa.');
    }

    public function requestExam(ThesisService $service): void
    {
        $this->validate([
            'examDraft' => ['required', 'file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf'],
            'examNote' => ['nullable', 'string', 'max:1000'],
        ], [], ['examDraft' => 'naskah (PDF)']);
        if ($this->attempt(fn () => $service->requestExam($this->thesis, auth()->user(), $this->examNote, $this->examDraft), 'Pendaftaran ujian terkirim ke kaprodi.')) {
            $this->reset('examDraft', 'examNote', 'openForm');
        }
    }

    public function openSchedule(int $examId): void
    {
        $exam = $this->exam($examId);
        $this->examId = $exam->id;
        $chair = $exam->examiners()->where('role', 'ketua')->value('lecturer_id');
        $other = $exam->examiners()->where('role', 'penguji')->value('lecturer_id');
        $this->schedule = [
            'date' => $exam->scheduled_at?->toDateString() ?? now()->addWeekdays(3)->toDateString(),
            'time' => $exam->scheduled_at?->format('H:i') ?? '09:00',
            'room' => $exam->room ?? '',
            'chair' => (string) ($chair ?? ''),
            'examiner' => (string) ($other ?? ''),
        ];
        $this->openForm = 'schedule';
    }

    public function saveSchedule(ThesisService $service): void
    {
        $this->validate([
            'schedule.date' => ['required', 'date'],
            'schedule.time' => ['required', 'date_format:H:i'],
            'schedule.room' => ['required', 'string', 'max:60'],
            'schedule.chair' => ['required', 'integer'],
            'schedule.examiner' => ['nullable', 'integer'],
        ], [], ['schedule.date' => 'tanggal', 'schedule.time' => 'jam', 'schedule.room' => 'ruang', 'schedule.chair' => 'ketua penguji']);
        $at = Carbon::parse($this->schedule['date'].' '.$this->schedule['time']);
        if ($this->attempt(fn () => $service->schedule($this->exam($this->examId), auth()->user(), $at, $this->schedule['room'], [$this->schedule['chair'], $this->schedule['examiner']]), 'Ujian dijadwalkan.')) {
            $this->openForm = null;
        }
    }

    public function rejectExam(int $examId, ThesisService $service): void
    {
        if ($this->attempt(fn () => $service->rejectExam($this->exam($examId), auth()->user(), $this->rejectNote) ?? true, 'Pendaftaran ujian ditolak.')) {
            $this->rejectNote = '';
        }
    }

    public function saveScore(int $examId, ThesisService $service): void
    {
        $this->validate(["scores.$examId.score" => ['required', 'numeric', 'between:0,100'], "scores.$examId.notes" => ['nullable', 'string', 'max:2000']], [], ["scores.$examId.score" => 'nilai']);
        $s = $this->scores[$examId];
        $this->attempt(fn () => $service->score($this->exam($examId), auth()->user(), (float) $s['score'], ($s['notes'] ?? '') ?: null), 'Nilai tersimpan.');
    }

    public function finalize(int $examId, ThesisService $service): void
    {
        $this->attempt(fn () => $service->finalize($this->exam($examId), auth()->user(), $this->needsRevision, $this->finalNote), 'Hasil ujian ditetapkan.');
    }

    public function saveSupervisors(ThesisService $service): void
    {
        if ($this->attempt(fn () => $service->changeSupervisors($this->thesis, auth()->user(), $this->supervisorIds) ?? true, 'Pembimbing diperbarui.')) {
            $this->openForm = null;
        }
    }

    private function exam(?int $id): ThesisExam
    {
        return ThesisExam::where('thesis_id', $this->thesis->id)->findOrFail($id);
    }

    public function render(ThesisService $service)
    {
        $user = auth()->user();
        $t = $this->thesis->fresh(['student', 'studyProgram', 'supervisors', 'reviewer']);
        $isOwner = $user->id === $t->student_id;
        $isHead = $user->can('theses.manage') || $t->isHeadOf($user);
        $exams = $t->exams()->with('examiners.lecturer')->get();
        $next = $t->nextExamKind();

        return view('livewire.thesis.thesis-show', [
            't' => $t,
            'isOwner' => $isOwner,
            'isHead' => $isHead,
            'isSupervisor' => $t->isSupervisor($user),
            'logs' => $t->logs()->with('lecturer')->get(),
            'approvedCount' => $t->approvedLogCount(),
            'exams' => $exams,
            'next' => $next,
            'canRequest' => $isOwner && $next && ! $t->hasOpenExam(),
            'lecturers' => $isHead ? $service->lecturerOptions($t->study_program_id) : collect(),
            'statusOrder' => ['submitted', 'proposal', 'research', 'finished'],
            'scheduledStatus' => ExamStatus::Scheduled,
        ])->layout('components.layouts.app')->title('Tugas akhir '.$t->student->name);
    }
}
