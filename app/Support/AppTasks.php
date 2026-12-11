<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;

class AppTasks
{
    public static function labels(): array
    {
        return [
            'todo' => ['tugas/kuis belum dikerjakan', 'classes.mine'],
            'to_grade' => ['tugas menunggu dinilai', 'classes.mine'],
        ];
    }

    public static function counts(User $user): array
    {
        $counts = [];
        if ($user->can('learn')) {
            $ids = $user->classrooms()->pluck('classrooms.id');
            $counts['todo'] = Assignment::whereIn('classroom_id', $ids)->where('due_at', '>', now())
                ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id))->count()
                + Quiz::whereIn('classroom_id', $ids)->where('is_published', true)->where('closes_at', '>', now())->where('opens_at', '<=', now())
                    ->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id)->whereNotNull('finished_at'))->count();
        }
        if ($user->can('teach')) {
            $counts['to_grade'] = Submission::whereNull('graded_at')->whereHas('assignment.classroom', fn ($q) => $q->where('lecturer_id', $user->id))->count();
            $counts['todo'] = $counts['to_grade'];
        }

        return $counts;
    }
}
