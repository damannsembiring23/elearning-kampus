<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Quiz;
use Livewire\Component;

/** Dosen menyusun soal pilihan ganda dan menerbitkan kuis. */
class QuizEditor extends Component
{
    use HandlesBusinessRules;

    public Quiz $quiz;

    public string $text = '';

    public array $options = ['', '', '', ''];

    public string $correct = '0';

    public int $points = 1;

    public function mount(Quiz $quiz): void
    {
        abort_unless($quiz->classroom->isTeacher(auth()->user()) || auth()->user()->can('classes.manage'), 403);
        $this->quiz = $quiz;
    }

    public function addQuestion(): void
    {
        $this->validate([
            'text' => ['required', 'string', 'max:2000'],
            'options.0' => ['required', 'string', 'max:500'], 'options.1' => ['required', 'string', 'max:500'],
            'options.2' => ['nullable', 'string', 'max:500'], 'options.3' => ['nullable', 'string', 'max:500'],
            'correct' => ['required', 'integer', 'between:0,3'],
            'points' => ['required', 'integer', 'between:1,10'],
        ], [], ['text' => 'soal', 'options.0' => 'pilihan A', 'options.1' => 'pilihan B', 'correct' => 'kunci jawaban']);

        $options = array_values(array_filter($this->options, fn ($o) => trim($o) !== ''));
        if ((int) $this->correct >= count($options) || trim($this->options[(int) $this->correct]) === '') {
            $this->addError('correct', 'Kunci jawaban harus pilihan yang terisi.');

            return;
        }
        $correctText = $this->options[(int) $this->correct];

        $this->quiz->questions()->create([
            'text' => $this->text, 'options' => $options, 'correct' => array_search($correctText, $options, true),
            'points' => $this->points, 'position' => $this->quiz->questions()->max('position') + 1,
        ]);
        $this->reset('text', 'options', 'correct', 'points');
        $this->dispatch('notify', message: 'Soal ditambahkan.');
    }

    public function deleteQuestion(int $id): void
    {
        if ($this->quiz->attempts()->exists()) {
            $this->dispatch('notify', type: 'error', message: 'Kuis sudah dikerjakan mahasiswa; soal tidak bisa dihapus.');

            return;
        }
        $this->quiz->questions()->whereKey($id)->delete();
    }

    public function togglePublish(): void
    {
        if (! $this->quiz->is_published && $this->quiz->questions()->count() === 0) {
            $this->dispatch('notify', type: 'error', message: 'Tambahkan minimal satu soal sebelum menerbitkan.');

            return;
        }
        $this->quiz->update(['is_published' => ! $this->quiz->is_published]);
        $this->dispatch('notify', message: $this->quiz->is_published ? 'Kuis diterbitkan.' : 'Kuis disembunyikan.');
    }

    public function render()
    {
        $q = $this->quiz->fresh(['classroom.course', 'questions']);
        $attempts = $q->attempts()->with('user')->whereNotNull('finished_at')->orderByDesc('score')->get();

        return view('livewire.learning.quiz-editor', ['q' => $q, 'attempts' => $attempts])->layout('components.layouts.app')->title($q->title);
    }
}
