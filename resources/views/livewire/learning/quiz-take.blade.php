@use('App\Support\Format')
<div>
    <x-page-header :title="$q->title" :subtitle="$q->classroom->label">
        <x-slot:actions><a href="{{ route('classes.show', ['classroom' => $q->classroom, 'tab' => 'kuis']) }}" wire:navigate class="btn-secondary">Kembali ke kelas</a></x-slot:actions>
    </x-page-header>

    @if (! $attempt)
        <div class="card card-body text-sm text-slate-600">Kuis tidak bisa dikerjakan saat ini.</div>
    @elseif ($attempt->finished_at)
        <div class="card card-body max-w-xl text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="h-6 w-6" /></span>
            <div class="mt-3 font-semibold">Kuis selesai {{ $attempt->finished_at->format('d/m/Y H:i') }}</div>
            @if ($q->show_result)
                <div class="mt-2 text-4xl font-bold tabular-nums">{{ Format::decimal($attempt->score, 0) }}</div>
                <div class="text-sm text-slate-500">{{ count($attempt->answers ?? []) }} dari {{ count($attempt->question_order) }} soal dijawab</div>
            @else
                <p class="mt-2 text-sm text-slate-500">Nilai diumumkan dosen.</p>
            @endif
        </div>
    @else
        <div class="sticky top-16 z-10 mb-4 flex items-center justify-between gap-3 rounded-xl bg-indigo-950 px-5 py-3 text-white shadow">
            <span class="text-sm">{{ count($answers) }} / {{ $ordered->count() }} dijawab · jawaban tersimpan otomatis</span>
            <span class="font-mono text-lg font-bold tabular-nums" x-data="{ s: {{ max(0, now()->diffInSeconds($attempt->deadline_at, false)) }} }"
                  x-init="setInterval(() => { if (s > 0) s--; else $wire.$refresh() }, 1000)"
                  x-text="String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(Math.floor(s % 60)).padStart(2, '0')"></span>
        </div>
        <div class="space-y-4">
            @foreach ($ordered as $i => $question)
                <fieldset class="card card-body" wire:key="tq-{{ $question->id }}">
                    <legend class="sr-only">Soal {{ $i + 1 }}</legend>
                    <div class="font-medium">{{ $i + 1 }}. {{ $question->text }}</div>
                    <div class="mt-3 space-y-2">
                        @foreach ($question->options as $k => $opt)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-2.5 text-sm {{ ($answers[$question->id] ?? null) === (string) $k ? 'border-indigo-600 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50' }}">
                                <input type="radio" name="q{{ $question->id }}" value="{{ $k }}" wire:model.live="answers.{{ $question->id }}" class="h-4 w-4">
                                <span class="font-semibold">{{ chr(65 + $k) }}.</span> {{ $opt }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <div class="mt-6 flex justify-end">
            <button type="button" wire:click="finish" wire:confirm="Selesaikan kuis? Jawaban tidak bisa diubah lagi." class="btn-primary px-6 py-3">Selesai & kirim jawaban</button>
        </div>
    @endif
</div>
