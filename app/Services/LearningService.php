<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\ForumThread;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Aturan e-learning: keanggotaan kelas, materi, tugas, kuis berwaktu, forum, rekap nilai. */
class LearningService
{
    public function join(User $user, string $key): Classroom
    {
        $classroom = Classroom::with('course')->where('enrollment_key', strtoupper(trim($key)))->first();
        if (! $classroom || $classroom->is_archived) {
            throw new BusinessRuleException('Kode kelas tidak ditemukan atau kelas sudah ditutup.');
        }
        if ($classroom->isTeacher($user)) {
            throw new BusinessRuleException('Anda dosen pengampu kelas ini.');
        }
        $classroom->members()->syncWithoutDetaching([$user->id]);

        return $classroom;
    }

    public function addMaterial(Classroom $classroom, User $user, array $data, ?UploadedFile $file = null): Material
    {
        $this->ensureTeacher($classroom, $user);
        if ($data['kind'] === 'file' && ! $file) {
            throw new BusinessRuleException('Pilih berkas materi.');
        }

        $material = $classroom->materials()->create($data);
        if ($file) {
            $material->update(['file_path' => $file->store('materi/'.$classroom->id, 'local'), 'file_name' => $file->getClientOriginalName()]);
        }

        return $material;
    }

    public function deleteMaterial(Material $material, User $user): void
    {
        $this->ensureTeacher($material->classroom, $user);
        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $material->delete();
    }

    public function submit(Assignment $assignment, User $user, ?string $text, ?UploadedFile $file): Submission
    {
        $assignment->loadMissing('classroom');
        if (! $assignment->classroom->isMember($user)) {
            throw new BusinessRuleException('Anda bukan peserta kelas ini.');
        }
        if ($assignment->isClosed()) {
            throw new BusinessRuleException('Batas pengumpulan ('.$assignment->due_at->format('d/m/Y H:i').') sudah lewat.');
        }
        if (blank($text) && ! $file) {
            throw new BusinessRuleException('Isi jawaban atau unggah berkas tugas.');
        }

        $existing = Submission::where('assignment_id', $assignment->id)->where('user_id', $user->id)->first();
        if ($existing?->graded_at) {
            throw new BusinessRuleException('Tugas sudah dinilai dan tidak bisa dikumpulkan ulang.');
        }

        $data = ['text' => $text, 'submitted_at' => now(), 'is_late' => now()->gt($assignment->due_at)];
        if ($file) {
            if ($existing?->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }
            $data['file_path'] = $file->store('tugas/'.$assignment->id, 'local');
            $data['file_name'] = $file->getClientOriginalName();
        }

        return Submission::updateOrCreate(['assignment_id' => $assignment->id, 'user_id' => $user->id], $data);
    }

    public function grade(Submission $submission, User $user, float $score, ?string $feedback): Submission
    {
        $submission->loadMissing('assignment.classroom');
        $this->ensureTeacher($submission->assignment->classroom, $user);
        if ($score < 0 || $score > $submission->assignment->max_score) {
            throw new BusinessRuleException('Nilai harus 0–'.$submission->assignment->max_score.'.');
        }
        $submission->update(['score' => $score, 'feedback' => $feedback, 'graded_at' => now()]);

        return $submission;
    }

    public function startQuiz(Quiz $quiz, User $user): QuizAttempt
    {
        $quiz->loadMissing('classroom', 'questions');
        if (! $quiz->classroom->isMember($user)) {
            throw new BusinessRuleException('Anda bukan peserta kelas ini.');
        }

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->first();
        if ($attempt) {
            return $this->finishIfExpired($attempt);
        }
        if (! $quiz->isOpen()) {
            throw new BusinessRuleException('Kuis dibuka '.$quiz->opens_at->format('d/m/Y H:i').' sampai '.$quiz->closes_at->format('d/m/Y H:i').'.');
        }
        if ($quiz->questions->isEmpty()) {
            throw new BusinessRuleException('Kuis belum punya soal.');
        }

        $order = $quiz->questions->pluck('id');

        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $user->id,
            'question_order' => ($quiz->shuffle ? $order->shuffle() : $order)->values()->all(),
            'answers' => [],
            'started_at' => now(),
            'deadline_at' => now()->addMinutes($quiz->duration_minutes)->min($quiz->closes_at),
        ]);
    }

    public function answer(QuizAttempt $attempt, int $questionId, int $option): QuizAttempt
    {
        $attempt = $this->finishIfExpired($attempt);
        if ($attempt->finished_at) {
            throw new BusinessRuleException('Waktu kuis sudah habis. Jawaban terakhir sudah tersimpan.');
        }
        if (! in_array($questionId, $attempt->question_order, true)) {
            throw new BusinessRuleException('Soal tidak dikenal.');
        }
        $answers = $attempt->answers ?? [];
        $answers[(string) $questionId] = $option;
        $attempt->update(['answers' => $answers]);

        return $attempt;
    }

    public function finishQuiz(QuizAttempt $attempt): QuizAttempt
    {
        return DB::transaction(function () use ($attempt) {
            $attempt = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->finished_at) {
                return $attempt;
            }
            $questions = $attempt->quiz->questions;
            $total = $questions->sum('points');
            $earned = $questions->filter(fn ($q) => (int) ($attempt->answers[(string) $q->id] ?? -1) === $q->correct)->sum('points');

            $attempt->update([
                'finished_at' => now()->min($attempt->deadline_at),
                'score' => $total > 0 ? round($earned / $total * 100, 2) : 0,
            ]);

            return $attempt;
        });
    }

    /** Waktu habis = kuis diselesaikan otomatis dengan jawaban yang sudah tersimpan. */
    public function finishIfExpired(QuizAttempt $attempt): QuizAttempt
    {
        if (! $attempt->finished_at && now()->gte($attempt->deadline_at)) {
            return $this->finishQuiz($attempt);
        }

        return $attempt;
    }

    public function postThread(Classroom $classroom, User $user, string $title, string $body): ForumThread
    {
        $this->ensureParticipant($classroom, $user);

        return $classroom->threads()->create(['user_id' => $user->id, 'title' => $title, 'body' => $body, 'last_activity_at' => now()]);
    }

    public function reply(ForumThread $thread, User $user, string $body): void
    {
        $this->ensureParticipant($thread->classroom, $user);
        $thread->posts()->create(['user_id' => $user->id, 'body' => $body]);
        $thread->update(['last_activity_at' => now()]);
    }

    /**
     * Rekap nilai kelas: tugas (skala 100) dan kuis, rata-rata keduanya.
     *
     * @return Collection<int, array{user: User, assignments: array, quizzes: array, average: ?float}>
     */
    public function gradebook(Classroom $classroom): Collection
    {
        $assignments = $classroom->assignments()->orderBy('due_at')->get();
        $quizzes = $classroom->quizzes()->orderBy('opens_at')->get();
        $subs = Submission::whereIn('assignment_id', $assignments->pluck('id'))->get()->groupBy('user_id');
        $attempts = QuizAttempt::whereIn('quiz_id', $quizzes->pluck('id'))->whereNotNull('finished_at')->get()->groupBy('user_id');

        return $classroom->members()->orderBy('name')->get()->map(function (User $u) use ($assignments, $quizzes, $subs, $attempts) {
            $a = $assignments->mapWithKeys(function ($as) use ($subs, $u) {
                $s = ($subs[$u->id] ?? collect())->firstWhere('assignment_id', $as->id);

                return [$as->id => $s?->score !== null ? round($s->score / $as->max_score * 100, 1) : null];
            })->all();
            $q = $quizzes->mapWithKeys(fn ($qz) => [$qz->id => ($attempts[$u->id] ?? collect())->firstWhere('quiz_id', $qz->id)?->score])->all();
            $values = array_filter([...array_values($a), ...array_values($q)], fn ($v) => $v !== null);

            return ['user' => $u, 'assignments' => $a, 'quizzes' => $q, 'average' => $values ? round(array_sum($values) / count($values), 1) : null];
        });
    }

    public function ensureTeacher(Classroom $classroom, User $user): void
    {
        if (! $classroom->isTeacher($user) && ! $user->can('classes.manage')) {
            throw new BusinessRuleException('Hanya dosen pengampu kelas ini yang bisa melakukannya.');
        }
    }

    private function ensureParticipant(Classroom $classroom, User $user): void
    {
        if (! $classroom->isTeacher($user) && ! $classroom->isMember($user)) {
            throw new BusinessRuleException('Anda bukan peserta kelas ini.');
        }
    }
}
