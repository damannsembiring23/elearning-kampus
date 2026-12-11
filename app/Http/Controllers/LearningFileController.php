<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Material;
use App\Models\Submission;
use App\Services\LearningService;
use App\Support\ExcelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LearningFileController extends Controller
{
    public function material(Request $request, Material $material)
    {
        abort_unless($material->classroom->canView($request->user()), 403);
        abort_unless($material->file_path && Storage::disk('local')->exists($material->file_path), 404);

        return Storage::disk('local')->download($material->file_path, $material->file_name);
    }

    public function submission(Request $request, Submission $submission)
    {
        $classroom = $submission->assignment->classroom;
        abort_unless($submission->user_id === $request->user()->id || $classroom->isTeacher($request->user()) || $request->user()->can('classes.manage'), 403);
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }

    public function gradebook(Request $request, Classroom $classroom, LearningService $service)
    {
        abort_unless($classroom->isTeacher($request->user()) || $request->user()->can('classes.manage'), 403);
        $assignments = $classroom->assignments()->orderBy('due_at')->get();
        $quizzes = $classroom->quizzes()->orderBy('opens_at')->get();

        $rows = $service->gradebook($classroom)->map(fn ($r) => [
            $r['user']->identity_number, $r['user']->name,
            ...array_map(fn ($a) => $r['assignments'][$a->id] ?? '', $assignments->all()),
            ...array_map(fn ($q) => $r['quizzes'][$q->id] ?? '', $quizzes->all()),
            $r['average'] ?? '',
        ])->all();

        return ExcelExport::download('nilai-'.$classroom->course->code.'-'.$classroom->name.'.xlsx',
            ['NIM', 'Nama', ...$assignments->pluck('title')->all(), ...$quizzes->pluck('title')->all(), 'Rata-rata'], $rows, 'Rekap nilai '.$classroom->label);
    }
}
