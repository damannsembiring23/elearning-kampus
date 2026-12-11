<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Quiz;
use App\Models\Submission;
use App\Models\User;

class AppDashboard
{
    public static function data(User $user): array
    {
        $data = [];
        if ($user->can('learn')) {
            $ids = $user->classrooms()->pluck('classrooms.id');
            $data['upcoming'] = collect()
                ->merge(Assignment::with('classroom.course')->whereIn('classroom_id', $ids)->where('due_at', '>', now())
                    ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id))->get()
                    ->map(fn ($a) => ['kind' => 'Tugas', 'title' => $a->title, 'class' => $a->classroom->course->name, 'at' => $a->due_at, 'url' => route('assignments.show', $a)]))
                ->merge(Quiz::with('classroom.course')->whereIn('classroom_id', $ids)->where('is_published', true)->where('closes_at', '>', now())
                    ->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id)->whereNotNull('finished_at'))->get()
                    ->map(fn ($q) => ['kind' => 'Kuis', 'title' => $q->title, 'class' => $q->classroom->course->name, 'at' => $q->closes_at, 'url' => route('classes.show', ['classroom' => $q->classroom_id, 'tab' => 'kuis'])]))
                ->sortBy('at')->values();
        }
        if ($user->can('teach')) {
            $data['to_grade'] = Submission::with(['assignment.classroom.course', 'user'])->whereNull('graded_at')
                ->whereHas('assignment.classroom', fn ($q) => $q->where('lecturer_id', $user->id))->orderBy('submitted_at')->take(10)->get();
        }
        if ($user->can('classes.manage')) {
            $data['stats'] = ['classes' => Classroom::where('is_archived', false)->count(), 'students' => User::role('mahasiswa')->count(), 'lecturers' => User::role('dosen')->count()];
        }

        return $data;
    }
}
