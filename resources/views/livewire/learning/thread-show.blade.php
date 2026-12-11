<div>
    <x-page-header :title="$t->title" :subtitle="$t->classroom->label.' · forum'">
        <x-slot:actions>
            <a href="{{ route('classes.show', ['classroom' => $t->classroom, 'tab' => 'forum']) }}" wire:navigate class="btn-secondary">Kembali</a>
            @if ($isTeacher)<button type="button" wire:click="togglePin" class="btn-secondary">{{ $t->is_pinned ? 'Lepas sematan' : 'Sematkan' }}</button>@endif
        </x-slot:actions>
    </x-page-header>
    <div class="max-w-3xl space-y-4">
        @foreach (collect([$t])->merge($t->posts) as $post)
            @php $teacher = $post->user_id === $t->classroom->lecturer_id; @endphp
            <article class="card card-body {{ $loop->first ? 'border-indigo-200' : '' }}">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full {{ $teacher ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800' }} text-sm font-semibold">{{ $post->user->initials() }}</span>
                    <div><div class="font-medium">{{ $post->user->name }} @if ($teacher)<span class="badge bg-amber-100 text-amber-800">Dosen</span>@endif</div><div class="text-xs text-slate-500">{{ $post->created_at->translatedFormat('j M Y H:i') }}</div></div>
                </div>
                <div class="mt-3 whitespace-pre-line text-slate-800">{{ $post->body }}</div>
            </article>
        @endforeach
        <form wire:submit="reply" class="card card-body space-y-3">
            <label for="reply" class="font-semibold">Balas</label>
            <textarea id="reply" wire:model="body" rows="3" class="input"></textarea>
            @error('body') <p class="error">{{ $message }}</p> @enderror
            <div class="flex justify-end"><button type="submit" class="btn-primary">Kirim balasan</button></div>
        </form>
    </div>
</div>
