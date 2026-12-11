<?php

namespace App\Livewire\Learning;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Classroom;
use App\Services\LearningService;
use Livewire\Component;

class MyClasses extends Component
{
    use HandlesBusinessRules;

    public string $key = '';

    public function join(LearningService $service)
    {
        $this->validate(['key' => ['required', 'string', 'max:12']], [], ['key' => 'kode kelas']);
        $classroom = $this->attempt(fn () => $service->join(auth()->user(), $this->key));
        if ($classroom) {
            session()->flash('success', 'Anda bergabung ke '.$classroom->label.'.');

            return $this->redirectRoute('classes.show', $classroom, navigate: true);
        }

        return null;
    }

    public function render()
    {
        $user = auth()->user();
        $classes = Classroom::with(['course', 'lecturer'])->withCount('members')
            ->where('is_archived', false)
            ->where(fn ($q) => $q->where('lecturer_id', $user->id)->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)))
            ->orderBy('term', 'desc')->get();

        return view('livewire.learning.my-classes', ['classes' => $classes, 'user' => $user])
            ->layout('components.layouts.app')->title('Kelas saya');
    }
}
