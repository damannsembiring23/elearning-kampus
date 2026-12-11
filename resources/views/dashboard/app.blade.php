@isset($app['upcoming'])
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Yang harus dikerjakan</span><a href="{{ route('classes.mine') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Kelas saya</a></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['upcoming'] as $item)
                <li><a href="{{ $item['url'] }}" wire:navigate class="flex items-center gap-4 px-5 py-3 hover:bg-slate-50">
                    <span class="badge {{ $item['kind'] === 'Kuis' ? 'bg-violet-100 text-violet-800' : 'bg-sky-100 text-sky-800' }}">{{ $item['kind'] }}</span>
                    <span class="min-w-0 flex-1"><span class="font-medium">{{ $item['title'] }}</span> <span class="text-sm text-slate-500">· {{ $item['class'] }}</span></span>
                    <span class="text-sm {{ $item['at']->diffInHours(now(), true) < 24 ? 'font-semibold text-rose-600' : 'text-slate-600' }}">{{ $item['at']->translatedFormat('D, j M H:i') }}</span>
                </a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada tugas atau kuis yang menunggu.</li>
            @endforelse
        </ul>
    </div>
@endisset
@isset($app['to_grade'])
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Tugas menunggu dinilai</div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['to_grade'] as $s)
                <li><a href="{{ route('assignments.show', $s->assignment) }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span><span class="font-medium">{{ $s->user->name }}</span> <span class="text-sm text-slate-500">· {{ $s->assignment->title }} · {{ $s->assignment->classroom->course->name }}</span></span><span class="text-sm text-slate-500">{{ $s->submitted_at->diffForHumans() }}</span></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Semua pengumpulan sudah dinilai.</li>
            @endforelse
        </ul>
    </div>
@endisset
@isset($app['stats'])
    @push('dashboard-stats')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat icon="layers" label="Kelas aktif" :value="$app['stats']['classes']" />
        <x-stat icon="users" label="Mahasiswa" :value="$app['stats']['students']" />
        <x-stat icon="user" label="Dosen" :value="$app['stats']['lecturers']" />
    </div>
    @endpush
@endisset
