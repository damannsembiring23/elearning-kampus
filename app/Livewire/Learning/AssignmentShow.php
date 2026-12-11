<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\LearningService;
use Livewire\Component;
use Livewire\WithFileUploads;

class AssignmentShow extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public Assignment $assignment;

    public string $text = '';

    public $file = null;

    /** @var array<int, array{score: mixed, feedback: ?string}> */
    public array $grades = [];

    public function mount(Assignment $assignment): void
    {
        abort_unless($assignment->classroom->canView(auth()->user()), 403);
        $this->assignment = $assignment;
        $mine = Submission::where('assignment_id', $assignment->id)->where('user_id', auth()->id())->first();
        $this->text = (string) ($mine?->text ?? '');
        foreach ($assignment->submissions()->get() as $s) {
            $this->grades[$s->id] = ['score' => $s->score ?? '', 'feedback' => $s->feedback ?? ''];
        }
    }

    public function submit(LearningService $service): void
    {
        $this->validate(['text' => ['nullable', 'string', 'max:20000'], 'file' => ['nullable', 'file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf,doc,docx,zip,jpg,png,ppt,pptx,xls,xlsx']], [], ['file' => 'berkas', 'text' => 'jawaban']);
        if ($this->attempt(fn () => $service->submit($this->assignment, auth()->user(), $this->text ?: null, $this->file), 'Tugas terkumpul.')) {
            $this->file = null;
        }
    }

    public function grade(int $submissionId, LearningService $service): void
    {
        $sub = Submission::where('assignment_id', $this->assignment->id)->findOrFail($submissionId);
        $g = $this->grades[$submissionId] ?? [];
        $this->validate(["grades.$submissionId.score" => ['required', 'numeric', 'min:0']], [], ["grades.$submissionId.score" => 'nilai']);
        $this->attempt(fn () => $service->grade($sub, auth()->user(), (float) $g['score'], ($g['feedback'] ?? '') ?: null), 'Nilai disimpan.');
    }

    public function render()
    {
        $a = $this->assignment->fresh(['classroom.course']);
        $user = auth()->user();
        $isTeacher = $a->classroom->isTeacher($user) || $user->can('classes.manage');

        return view('livewire.learning.assignment-show', [
            'a' => $a,
            'isTeacher' => $isTeacher,
            'mine' => Submission::where('assignment_id', $a->id)->where('user_id', $user->id)->first(),
            'submissions' => $isTeacher ? $a->submissions()->with('user')->orderBy('submitted_at')->get() : collect(),
            'missing' => $isTeacher ? $a->classroom->members()->whereNotIn('users.id', $a->submissions()->pluck('user_id'))->orderBy('name')->get() : collect(),
        ])->layout('components.layouts.app')->title($a->title);
    }
}
