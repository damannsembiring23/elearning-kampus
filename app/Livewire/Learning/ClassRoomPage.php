<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use App\Services\LearningService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ruang kelas: materi per pertemuan, tugas, kuis, forum, peserta, dan nilai. */
class ClassRoomPage extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public Classroom $classroom;

    #[Url]
    public string $tab = 'materi';

    /** Form yang sedang dibuka: material | assignment | quiz | thread | null */
    public ?string $openForm = null;

    public array $material = ['week' => 1, 'title' => '', 'kind' => 'text', 'body' => '', 'url' => ''];

    public $materialFile = null;

    public array $assignment = ['title' => '', 'instructions' => '', 'due_at' => '', 'allow_late' => false, 'max_score' => 100];

    public array $quiz = ['title' => '', 'opens_at' => '', 'closes_at' => '', 'duration_minutes' => 30];

    public array $thread = ['title' => '', 'body' => ''];

    public string $nims = '';

    public function mount(Classroom $classroom): void
    {
        abort_unless($classroom->canView(auth()->user()), 403, 'Anda bukan peserta kelas ini.');
        $this->classroom = $classroom;
    }

    private function teacherOnly(): void
    {
        abort_unless($this->classroom->isTeacher(auth()->user()) || auth()->user()->can('classes.manage'), 403);
    }

    public function saveMaterial(LearningService $service): void
    {
        $this->teacherOnly();
        $this->validate([
            'material.week' => ['required', 'integer', 'between:1,16'],
            'material.title' => ['required', 'string', 'max:200'],
            'material.kind' => ['required', 'in:text,link,file'],
            'material.body' => ['nullable', 'required_if:material.kind,text', 'string', 'max:20000'],
            'material.url' => ['nullable', 'required_if:material.kind,link', 'url', 'max:500'],
            'materialFile' => ['nullable', 'required_if:material.kind,file', 'file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,zip,jpg,png,mp4'],
        ], [], ['material.week' => 'pertemuan', 'material.title' => 'judul', 'material.body' => 'isi', 'material.url' => 'tautan', 'materialFile' => 'berkas']);

        if ($this->attempt(fn () => $service->addMaterial($this->classroom, auth()->user(), $this->material, $this->materialFile), 'Materi ditambahkan.')) {
            $this->reset('openForm', 'materialFile');
            $this->material = ['week' => $this->material['week'], 'title' => '', 'kind' => 'text', 'body' => '', 'url' => ''];
        }
    }

    public function deleteMaterial(int $id, LearningService $service): void
    {
        $this->attempt(fn () => $service->deleteMaterial(Material::where('classroom_id', $this->classroom->id)->findOrFail($id), auth()->user()), 'Materi dihapus.');
    }

    public function saveAssignment(): void
    {
        $this->teacherOnly();
        $data = $this->validate([
            'assignment.title' => ['required', 'string', 'max:200'],
            'assignment.instructions' => ['required', 'string', 'max:5000'],
            'assignment.due_at' => ['required', 'date', 'after:now'],
            'assignment.allow_late' => ['boolean'],
            'assignment.max_score' => ['required', 'integer', 'between:1,1000'],
        ], ['assignment.due_at.after' => 'Batas waktu harus di masa depan.'], ['assignment.title' => 'judul', 'assignment.instructions' => 'petunjuk', 'assignment.due_at' => 'batas waktu'])['assignment'];

        $this->classroom->assignments()->create($data);
        $this->reset('openForm', 'assignment');
        $this->dispatch('notify', message: 'Tugas dibuat.');
    }

    public function saveQuiz()
    {
        $this->teacherOnly();
        $data = $this->validate([
            'quiz.title' => ['required', 'string', 'max:200'],
            'quiz.opens_at' => ['required', 'date'],
            'quiz.closes_at' => ['required', 'date', 'after:quiz.opens_at'],
            'quiz.duration_minutes' => ['required', 'integer', 'between:5,240'],
        ], [], ['quiz.title' => 'judul', 'quiz.opens_at' => 'waktu buka', 'quiz.closes_at' => 'waktu tutup', 'quiz.duration_minutes' => 'durasi'])['quiz'];

        $quiz = $this->classroom->quizzes()->create($data);

        return $this->redirectRoute('quizzes.edit', $quiz, navigate: true);
    }

    public function saveThread(LearningService $service): void
    {
        $data = $this->validate(['thread.title' => ['required', 'string', 'max:200'], 'thread.body' => ['required', 'string', 'max:5000']], [], ['thread.title' => 'judul', 'thread.body' => 'isi'])['thread'];
        if ($this->attempt(fn () => $service->postThread($this->classroom, auth()->user(), $data['title'], $data['body']), 'Diskusi dibuat.')) {
            $this->reset('openForm', 'thread');
        }
    }

    public function addMembers(): void
    {
        $this->teacherOnly();
        $list = collect(preg_split('/[\s,;]+/', $this->nims))->filter()->unique();
        $users = User::whereIn('identity_number', $list)->role('mahasiswa')->get();
        $this->classroom->members()->syncWithoutDetaching($users->pluck('id'));
        $missing = $list->diff($users->pluck('identity_number'));
        $this->nims = '';
        $this->dispatch('notify', message: $users->count().' mahasiswa ditambahkan.'.($missing->isNotEmpty() ? ' Tidak ditemukan: '.$missing->implode(', ') : ''), type: $missing->isNotEmpty() ? 'error' : 'success');
    }

    public function removeMember(int $userId): void
    {
        $this->teacherOnly();
        $this->classroom->members()->detach($userId);
        $this->dispatch('notify', message: 'Peserta dikeluarkan dari kelas.');
    }

    public function render(LearningService $service)
    {
        $user = auth()->user();
        $c = $this->classroom->fresh(['course.studyProgram', 'lecturer']);
        $isTeacher = $c->isTeacher($user) || $user->can('classes.manage');

        $data = ['c' => $c, 'isTeacher' => $isTeacher, 'user' => $user];
        $data['materials'] = $c->materials()->when(! $isTeacher, fn ($q) => $q->where('is_published', true))->orderBy('week')->orderBy('id')->get()->groupBy('week');
        $data['assignments'] = $c->assignments()->withCount(['submissions', 'submissions as ungraded_count' => fn ($q) => $q->whereNull('graded_at')])->orderBy('due_at')->get();
        $data['mySubmissions'] = Submission::where('user_id', $user->id)->whereIn('assignment_id', $data['assignments']->pluck('id'))->get()->keyBy('assignment_id');
        $data['quizzes'] = $c->quizzes()->when(! $isTeacher, fn ($q) => $q->where('is_published', true))->withCount(['questions', 'attempts'])
            ->with(['attempts' => fn ($q) => $q->where('user_id', $user->id)])->orderBy('opens_at')->get();
        $data['threads'] = $c->threads()->with('user')->withCount('posts')->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->get();
        $data['members'] = $this->tab === 'peserta' ? $c->members()->orderBy('name')->get() : collect();
        $data['gradebook'] = $this->tab === 'nilai' ? $service->gradebook($c) : collect();
        $data['memberCount'] = $c->members()->count();

        return view('livewire.learning.class-room', $data)->layout('components.layouts.app')->title($c->label);
    }
}
