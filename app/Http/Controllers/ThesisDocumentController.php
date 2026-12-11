<?php

namespace App\Http\Controllers;

use App\Enums\ExamStatus;
use App\Enums\ThesisStatus;
use App\Models\StudyProgram;
use App\Models\SupervisionLog;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Support\CampusInfo;
use App\Support\ExcelExport;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Berkas tugas akhir, kartu bimbingan, berita acara ujian, ekspor rekap, dan jadwal publik. */
class ThesisDocumentController extends Controller
{
    public function file(Request $request, Thesis $thesis, string $kind)
    {
        abort_unless($thesis->canView($request->user()), 403);
        $path = $kind === 'final' ? $thesis->final_path : $thesis->proposal_path;
        $name = $kind === 'final' ? $thesis->final_name : $thesis->proposal_name;

        return $this->send($path, $name);
    }

    public function logFile(Request $request, SupervisionLog $log)
    {
        abort_unless($log->thesis->canView($request->user()), 403);

        return $this->send($log->file_path, $log->file_name);
    }

    public function draft(Request $request, ThesisExam $exam)
    {
        abort_unless($exam->thesis->canView($request->user()), 403);

        return $this->send($exam->draft_path, $exam->draft_name);
    }

    public function card(Request $request, Thesis $thesis)
    {
        abort_unless($thesis->canView($request->user()), 403);
        $thesis->load('student', 'studyProgram.faculty', 'supervisors');

        return Pdf::stream('pdf.supervision-card', [
            't' => $thesis,
            'logs' => $thesis->logs()->with('lecturer')->where('status', 'approved')->reorder()->orderBy('met_on')->get(),
            'campus' => CampusInfo::get(),
        ], 'kartu-bimbingan-'.$thesis->student->identity_number.'.pdf');
    }

    public function minutes(Request $request, ThesisExam $exam)
    {
        abort_unless($exam->thesis->canView($request->user()), 403);
        abort_unless($exam->status === ExamStatus::Finished, 404, 'Berita acara terbit setelah hasil ujian ditetapkan.');
        $exam->load('thesis.student', 'thesis.studyProgram.faculty', 'examiners.lecturer');

        return Pdf::stream('pdf.exam-minutes', ['e' => $exam, 't' => $exam->thesis, 'campus' => CampusInfo::get()], 'berita-acara-'.$exam->thesis->student->identity_number.'.pdf');
    }

    public function export(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('theses.review') || $user->can('theses.manage'), 403);
        $rows = Thesis::with('student', 'studyProgram', 'supervisors')
            ->withCount(['logs as approved_logs' => fn ($q) => $q->where('status', 'approved')])
            ->when(! $user->can('theses.manage'), fn ($q) => $q->where('study_program_id', $user->study_program_id ?? 0))
            ->when($request->filled('prodi') && $user->can('theses.manage'), fn ($q) => $q->where('study_program_id', $request->query('prodi')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('field'), fn ($q) => $q->where('field', $request->query('field')))
            ->when($request->filled('q'), fn ($q) => $q->whereLike('title', '%'.$request->query('q').'%'))
            ->orderBy('study_program_id')->orderBy('id')->get()
            ->map(fn (Thesis $t) => [
                $t->student->identity_number, $t->student->name, $t->studyProgram->name, $t->title, $t->field,
                $t->supervisors->get(0)?->name, $t->supervisors->get(1)?->name, $t->approved_logs, $t->status->label(),
                $t->approved_at?->format('d/m/Y'), $t->finished_at?->format('d/m/Y'), $t->final_score, $t->final_letter,
            ]);

        return ExcelExport::download('rekap-tugas-akhir-'.now()->format('Ymd').'.xlsx',
            ['NIM', 'Nama', 'Prodi', 'Judul', 'Bidang', 'Pembimbing 1', 'Pembimbing 2', 'Bimbingan disetujui', 'Status', 'Judul disetujui', 'Lulus', 'Nilai', 'Huruf'],
            $rows, 'Rekap tugas akhir');
    }

    /** Jadwal seminar & sidang terbuka untuk umum (mahasiswa lain boleh hadir). */
    public function schedule(Request $request)
    {
        $prodi = $request->integer('prodi') ?: null;

        return view('public.schedule', [
            'campus' => CampusInfo::get(),
            'programs' => StudyProgram::orderBy('name')->get(),
            'prodi' => $prodi,
            'exams' => ThesisExam::with('thesis.student', 'thesis.studyProgram')
                ->where('status', ExamStatus::Scheduled->value)->where('scheduled_at', '>=', now()->startOfDay())
                ->when($prodi, fn ($q) => $q->whereHas('thesis', fn ($t) => $t->where('study_program_id', $prodi)))
                ->orderBy('scheduled_at')->take(60)->get()->groupBy(fn ($e) => $e->scheduled_at->toDateString()),
            'finishedCount' => Thesis::where('status', ThesisStatus::Finished->value)->whereYear('finished_at', now()->year)->count(),
        ]);
    }

    private function send(?string $path, ?string $name)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $name);
    }
}
