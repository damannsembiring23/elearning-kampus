<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\LearningService;
use Livewire\Component;

/** Mahasiswa mengerjakan kuis: jawaban tersimpan setiap dipilih, selesai otomatis saat waktu habis. */
class QuizTake extends Component
{
    use HandlesBusinessRules;

    public Quiz $quiz;

    public ?int $attemptId = null;

    public array $answers = [];

    public function mount(Quiz $quiz, LearningService $service): void
    {
        abort_unless($quiz->classroom->isMember(auth()->user()), 403);
        $this->quiz = $quiz;
        $attempt = $this->attempt(fn () => $service->startQuiz($quiz, auth()->user()));
        if ($attempt) {
            $this->attemptId = $attempt->id;
            $this->answers = array_map('strval', $attempt->answers ?? []);
        }
    }

    public function updatedAnswers($value, $questionId): void
    {
        $attempt = QuizAttempt::where('user_id', auth()->id())->findOrFail($this->attemptId);
        $this->attempt(fn () => app(LearningService::class)->answer($attempt, (int) $questionId, (int) $value));
    }

    public function finish(LearningService $service): void
    {
        $attempt = QuizAttempt::where('user_id', auth()->id())->findOrFail($this->attemptId);
        $this->attempt(fn () => $service->finishQuiz($attempt), 'Kuis selesai dan jawaban terkirim.');
    }

    public function render(LearningService $service)
    {
        $attempt = $this->attemptId ? $service->finishIfExpired(QuizAttempt::find($this->attemptId)) : null;
        $questions = $attempt ? $this->quiz->questions()->get()->keyBy('id') : collect();

        return view('livewire.learning.quiz-take', [
            'q' => $this->quiz->load('classroom.course'),
            'attempt' => $attempt,
            'ordered' => $attempt ? collect($attempt->question_order)->map(fn ($id) => $questions[$id] ?? null)->filter()->values() : collect(),
        ])->layout('components.layouts.app')->title($this->quiz->title);
    }
}
