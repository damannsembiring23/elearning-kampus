<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\ForumThread;
use App\Services\LearningService;
use Livewire\Component;

class ThreadShow extends Component
{
    use HandlesBusinessRules;

    public ForumThread $thread;

    public string $body = '';

    public function mount(ForumThread $thread): void
    {
        abort_unless($thread->classroom->canView(auth()->user()), 403);
        $this->thread = $thread;
    }

    public function reply(LearningService $service): void
    {
        $this->validate(['body' => ['required', 'string', 'max:5000']], [], ['body' => 'balasan']);
        if ($this->attempt(fn () => $service->reply($this->thread, auth()->user(), $this->body) ?? true)) {
            $this->body = '';
        }
    }

    public function togglePin(): void
    {
        abort_unless($this->thread->classroom->isTeacher(auth()->user()), 403);
        $this->thread->update(['is_pinned' => ! $this->thread->is_pinned]);
    }

    public function render()
    {
        $t = $this->thread->fresh(['classroom.course', 'user', 'posts.user']);

        return view('livewire.learning.thread-show', ['t' => $t, 'isTeacher' => $t->classroom->isTeacher(auth()->user())])
            ->layout('components.layouts.app')->title($t->title);
    }
}
