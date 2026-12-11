<?php

namespace App\Support;

use App\Models\SupervisionLog;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Models\User;

class AppDashboard
{
    public static function data(User $user): array
    {
        $data = [];
        if ($user->can('thesis.own')) {
            $t = Thesis::with('supervisors')->where('student_id', $user->id)->latest('id')->first();
            $data['mine'] = $t;
            if ($t) {
                $data['mine_logs'] = $t->approvedLogCount();
                $data['mine_next'] = $t->nextExamKind();
                $data['mine_exam'] = $t->exams()->whereIn('status', ['requested', 'scheduled'])->latest('id')->first();
            }
        }
        if ($user->can('thesis.supervise')) {
            $data['to_sign'] = SupervisionLog::with('thesis.student')->where('lecturer_id', $user->id)->where('status', 'pending')->orderBy('met_on')->take(6)->get();
            $data['my_exams'] = ThesisExam::with('thesis.student')->where('status', 'scheduled')->where('scheduled_at', '>=', now()->subDay())
                ->whereHas('examiners', fn ($q) => $q->where('lecturer_id', $user->id))->orderBy('scheduled_at')->take(5)->get();
        }
        if ($user->can('theses.review') || $user->can('theses.manage')) {
            $q = Thesis::query()->when(! $user->can('theses.manage'), fn ($w) => $w->where('study_program_id', $user->study_program_id ?? 0));
            $data['stats'] = [
                'submitted' => (clone $q)->where('status', 'submitted')->count(),
                'active' => (clone $q)->whereIn('status', ['proposal', 'research'])->count(),
                'finished' => (clone $q)->where('status', 'finished')->whereYear('finished_at', now()->year)->count(),
                'stalled' => (clone $q)->whereIn('status', ['proposal', 'research'])
                    ->whereDoesntHave('logs', fn ($l) => $l->where('met_on', '>=', now()->subDays(60)))->count(),
            ];
        }

        return $data;
    }
}
