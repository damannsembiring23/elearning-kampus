@use('App\Support\Format')
<div>
    <x-page-header :title="$q->title" :subtitle="$q->classroom->label.' · '.$q->opens_at->format('d/m H:i').'–'.$q->closes_at->format('d/m/Y H:i').' · '.$q->duration_minutes.' menit'">
        <x-slot:actions>
            <a href="{{ route('classes.show', ['classroom' => $q->classroom, 'tab' => 'kuis']) }}" wire:navigate class="btn-secondary">Kembali</a>
            <button type="button" wire:click="togglePublish" class="{{ $q->is_published ? 'btn-secondary' : 'btn-primary' }}">{{ $q->is_published ? 'Sembunyikan' : 'Terbitkan kuis' }}</button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
            @forelse ($q->questions as $i => $question)
                <div class="card card-body" wire:key="qq-{{ $question->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="font-medium">{{ $i + 1 }}. {{ $question->text }} <span class="text-xs font-normal text-slate-500">({{ $question->points }} poin)</span></div>
                        <button type="button" wire:click="deleteQuestion({{ $question->id }})" wire:confirm="Hapus soal ini?" class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus soal"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <ol class="mt-2 space-y-1 text-sm">
                        @foreach ($question->options as $k => $opt)
                            <li class="{{ $k === $question->correct ? 'font-semibold text-emerald-700' : 'text-slate-700' }}">{{ chr(65 + $k) }}. {{ $opt }} @if ($k === $question->correct)<x-icon name="check" class="inline h-4 w-4" />@endif</li>
                        @endforeach
                    </ol>
                </div>
            @empty
                <div class="card card-body text-sm text-slate-500">Belum ada soal.</div>
            @endforelse

            @if ($attempts->isNotEmpty())
                <div class="card">
                    <div class="border-b border-slate-200 px-5 py-3 font-semibold">Hasil ({{ $attempts->count() }} selesai · rata-rata {{ Format::decimal($attempts->avg('score'), 1) }})</div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($attempts as $at)
                            <li class="flex justify-between px-5 py-2"><span>{{ $at->user->name }}</span><span class="font-semibold tabular-nums">{{ Format::decimal($at->score, 0) }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <form wire:submit="addQuestion" class="card card-body space-y-3 self-start lg:col-span-2">
            <div class="font-semibold">Tambah soal pilihan ganda</div>
            <textarea wire:model="text" rows="3" class="input" placeholder="Tulis pertanyaan"></textarea>
            @error('text') <p class="error">{{ $message }}</p> @enderror
            @foreach (range(0, 3) as $k)
                <div class="flex items-center gap-2">
                    <input type="radio" wire:model="correct" value="{{ $k }}" class="h-4 w-4" aria-label="Kunci {{ chr(65 + $k) }}">
                    <span class="w-5 text-sm font-semibold">{{ chr(65 + $k) }}</span>
                    <input wire:model="options.{{ $k }}" class="input py-1.5" placeholder="Pilihan {{ chr(65 + $k) }}{{ $k > 1 ? ' (opsional)' : '' }}">
                </div>
                @error('options.'.$k) <p class="error">{{ $message }}</p> @enderror
            @endforeach
            @error('correct') <p class="error">{{ $message }}</p> @enderror
            <p class="text-xs text-slate-500">Pilih bulatan di kiri untuk menandai kunci jawaban.</p>
            <div class="flex items-center gap-2"><label for="pts" class="text-sm">Poin</label><input id="pts" type="number" min="1" max="10" wire:model="points" class="input w-20"></div>
            <button type="submit" class="btn-primary w-full">Tambah soal</button>
        </form>
    </div>
</div>
