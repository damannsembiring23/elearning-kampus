<div>
    <x-page-header title="Kelas saya">
        <x-slot:actions>
            @can('learn')
                <form wire:submit="join" class="flex gap-2">
                    <input wire:model="key" class="input w-40 font-mono uppercase" placeholder="Kode kelas" aria-label="Kode kelas">
                    <button type="submit" class="btn-primary">Gabung</button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>
    @error('key') <p class="error -mt-4 mb-4">{{ $message }}</p> @enderror

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($classes as $c)
            <a href="{{ route('classes.show', $c) }}" wire:navigate class="card group block overflow-hidden hover:border-indigo-300 hover:shadow-md">
                <div class="bg-indigo-950 px-5 py-4 text-white">
                    <div class="font-mono text-xs text-indigo-200">{{ $c->course->code }} · kelas {{ $c->name }} · {{ $c->term }}</div>
                    <div class="mt-1 text-lg font-semibold">{{ $c->course->name }}</div>
                </div>
                <div class="card-body text-sm">
                    <div class="text-slate-600">{{ $c->lecturer->name }}</div>
                    <div class="mt-1 text-slate-500">{{ $c->schedule }}</div>
                    <div class="mt-3 flex items-center justify-between">
                        <span class="text-slate-500">{{ $c->members_count }} peserta</span>
                        @if ($c->lecturer_id === $user->id)<span class="badge bg-amber-100 text-amber-800">Anda mengajar</span>@endif
                    </div>
                </div>
            </a>
        @empty
            <div class="card card-body text-sm text-slate-500 md:col-span-2 xl:col-span-3">
                Belum ada kelas. @can('learn') Masukkan kode kelas dari dosen untuk bergabung. @endcan
            </div>
        @endforelse
    </div>
</div>
