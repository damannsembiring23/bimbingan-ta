<?php

namespace App\Support;

use App\Models\ExamExaminer;
use App\Models\SupervisionLog;
use App\Models\Thesis;
use App\Models\ThesisExam;
use App\Models\User;

class AppTasks
{
    public static function labels(): array
    {
        return [
            'to_sign' => ['catatan bimbingan menunggu paraf', 'lecturer.supervisees'],
            'to_score' => ['ujian menunggu nilai Anda', 'lecturer.exams'],
            'titles' => ['judul menunggu ditinjau', 'head.titles'],
            'exams' => ['ujian perlu dijadwalkan / ditetapkan', 'head.exams'],
        ];
    }

    public static function counts(User $user): array
    {
        $counts = [];
        if ($user->can('thesis.supervise')) {
            $counts['to_sign'] = SupervisionLog::where('lecturer_id', $user->id)->where('status', 'pending')->count();
            $counts['to_score'] = ExamExaminer::where('lecturer_id', $user->id)->whereNull('scored_at')
                ->whereHas('exam', fn ($q) => $q->where('status', 'scheduled')->where('scheduled_at', '<=', now()))->count();
        }
        if ($user->can('theses.review') || $user->can('theses.manage')) {
            $scope = fn ($q) => $user->can('theses.manage') ? $q : $q->where('study_program_id', $user->study_program_id ?? 0);
            $counts['titles'] = $scope(Thesis::where('status', 'submitted'))->count();
            $counts['exams'] = ThesisExam::whereHas('thesis', $scope)
                ->where(fn ($q) => $q->where('status', 'requested')->orWhere(fn ($w) => $w->where('status', 'scheduled')->where('scheduled_at', '<=', now())))->count();
        }

        return $counts;
    }
}
