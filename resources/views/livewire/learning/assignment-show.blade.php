@use('App\Support\Format')
<div>
    <x-page-header :title="$a->title" :subtitle="$a->classroom->label.' · batas '.$a->due_at->translatedFormat('l, j F Y H:i')">
        <x-slot:actions><a href="{{ route('classes.show', ['classroom' => $a->classroom, 'tab' => 'tugas']) }}" wire:navigate class="btn-secondary">Kembali ke kelas</a></x-slot:actions>
    </x-page-header>

    <div class="card card-body mb-6">
        <div class="whitespace-pre-line text-slate-800">{{ $a->instructions }}</div>
        <div class="mt-4 text-sm text-slate-500">Nilai maksimal {{ $a->max_score }} · {{ $a->allow_late ? 'pengumpulan terlambat diterima dan ditandai' : 'pengumpulan ditutup tepat pada batas waktu' }}</div>
    </div>

    @if (! $isTeacher)
        <div class="grid gap-6 lg:grid-cols-3">
            <form wire:submit="submit" class="card lg:col-span-2">
                <div class="space-y-4 p-5">
                    <div>
                        <label class="label" for="text">Jawaban</label>
                        <textarea id="text" wire:model="text" rows="6" class="input" @disabled($mine?->graded_at || $a->isClosed())></textarea>
                    </div>
                    <div>
                        <label class="label" for="file">Berkas (maks. 10 MB)</label>
                        <input id="file" type="file" wire:model="file" class="block w-full text-sm" @disabled($mine?->graded_at || $a->isClosed())>
                        @error('file') <p class="error">{{ $message }}</p> @enderror
                        @if ($mine?->file_name)<p class="mt-1 text-sm">Berkas terkumpul: <a href="{{ route('submissions.download', $mine) }}" class="text-indigo-700 hover:underline">{{ $mine->file_name }}</a></p>@endif
                    </div>
                </div>
                @unless ($mine?->graded_at || $a->isClosed())
                    <div class="flex justify-end border-t border-slate-200 p-4"><button type="submit" class="btn-primary">{{ $mine ? 'Kumpulkan ulang' : 'Kumpulkan' }}</button></div>
                @endunless
            </form>
            <div class="card card-body self-start text-sm">
                <div class="font-semibold">Status</div>
                @if ($mine?->graded_at)
                    <div class="mt-2 text-3xl font-bold tabular-nums">{{ Format::decimal($mine->score, 0) }}<span class="text-base font-normal text-slate-500">/{{ $a->max_score }}</span></div>
                    @if ($mine->feedback)<p class="mt-2 rounded-lg bg-slate-50 p-3 text-slate-700">“{{ $mine->feedback }}”</p>@endif
                @elseif ($mine)
                    <p class="mt-2 text-slate-600">Terkumpul {{ $mine->submitted_at->format('d/m/Y H:i') }}{{ $mine->is_late ? ' (terlambat)' : '' }}. Menunggu dinilai; Anda masih bisa mengumpulkan ulang sebelum dinilai.</p>
                @elseif ($a->isClosed())
                    <p class="mt-2 text-rose-600">Batas waktu sudah lewat.</p>
                @else
                    <p class="mt-2 text-slate-600">Belum dikumpulkan. Sisa waktu {{ now()->diffForHumans($a->due_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}.</p>
                @endif
            </div>
        </div>
    @else
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Pengumpulan ({{ $submissions->count() }})</div>
            <ul class="divide-y divide-slate-100">
                @forelse ($submissions as $s)
                    <li class="grid gap-3 px-5 py-4 lg:grid-cols-[1fr_22rem]" wire:key="s-{{ $s->id }}">
                        <div class="min-w-0">
                            <div class="font-medium">{{ $s->user->name }} <span class="font-mono text-xs text-slate-500">{{ $s->user->identity_number }}</span></div>
                            <div class="text-sm text-slate-500">{{ $s->submitted_at->format('d/m/Y H:i') }} @if ($s->is_late)<span class="badge bg-rose-100 text-rose-700">terlambat</span>@endif</div>
                            @if ($s->text)<p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($s->text, 600) }}</p>@endif
                            @if ($s->file_name)<a href="{{ route('submissions.download', $s) }}" class="mt-1 inline-block text-sm text-indigo-700 hover:underline">{{ $s->file_name }}</a>@endif
                        </div>
                        <form wire:submit="grade({{ $s->id }})" class="flex flex-wrap items-start gap-2">
                            <input type="number" step="0.5" min="0" max="{{ $a->max_score }}" wire:model="grades.{{ $s->id }}.score" class="input w-24 text-right" placeholder="Nilai" aria-label="Nilai {{ $s->user->name }}">
                            <input wire:model="grades.{{ $s->id }}.feedback" class="input min-w-0 flex-1" placeholder="Umpan balik (opsional)">
                            <button type="submit" class="btn-primary btn-sm">{{ $s->graded_at ? 'Ubah' : 'Nilai' }}</button>
                            @error('grades.'.$s->id.'.score') <p class="error w-full">{{ $message }}</p> @enderror
                        </form>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada yang mengumpulkan.</li>
                @endforelse
            </ul>
            @if ($missing->isNotEmpty())
                <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-600"><span class="font-medium">Belum mengumpulkan ({{ $missing->count() }}):</span> {{ $missing->pluck('name')->implode(', ') }}</div>
            @endif
        </div>
    @endif
</div>
