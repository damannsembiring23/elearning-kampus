@use('App\Support\Format')
<div>
    <div class="card mb-6 overflow-hidden">
        <div class="bg-indigo-950 px-6 py-6 text-white">
            <div class="font-mono text-xs text-indigo-200">{{ $c->course->code }} · {{ $c->course->sks }} SKS · {{ $c->course->studyProgram->full_name }}</div>
            <h1 class="mt-1 text-2xl font-semibold">{{ $c->course->name }} — kelas {{ $c->name }}</h1>
            <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-indigo-100">
                <span>{{ $c->lecturer->name }}</span><span>{{ $c->term }}</span>@if ($c->schedule)<span>{{ $c->schedule }}</span>@endif<span>{{ $memberCount }} peserta</span>
                @if ($isTeacher && $c->enrollment_key)<span>Kode kelas: <span class="font-mono font-semibold text-amber-300">{{ $c->enrollment_key }}</span></span>@endif
            </div>
        </div>
        <div class="flex gap-1 overflow-x-auto px-4" role="tablist">
            @foreach (['materi' => 'Materi', 'tugas' => 'Tugas', 'kuis' => 'Kuis', 'forum' => 'Forum', 'peserta' => 'Peserta', 'nilai' => $isTeacher ? 'Rekap nilai' : 'Nilai saya'] as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        class="-mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium {{ $tab === $key ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- ================= MATERI ================= --}}
    @if ($tab === 'materi')
        @if ($isTeacher)
            <div class="mb-4"><button type="button" wire:click="$set('openForm', 'material')" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah materi</button></div>
        @endif
        <div class="space-y-4">
            @forelse ($materials as $week => $items)
                <div class="card">
                    <div class="border-b border-slate-200 px-5 py-3 font-semibold">Pertemuan {{ $week }}</div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($items as $m)
                            <li class="px-5 py-4" wire:key="m-{{ $m->id }}">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"><x-icon :name="['text' => 'file-text', 'link' => 'external', 'file' => 'inbox'][$m->kind]" class="h-4 w-4" /></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-medium">{{ $m->title }}</div>
                                        @if ($m->kind === 'text')<div class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $m->body }}</div>@endif
                                        @if ($m->kind === 'link')<a href="{{ $m->url }}" target="_blank" rel="noopener" class="text-sm text-indigo-700 hover:underline">{{ $m->url }}</a>@endif
                                        @if ($m->kind === 'file')<a href="{{ route('materials.download', $m) }}" class="text-sm text-indigo-700 hover:underline">{{ $m->file_name }}</a>@endif
                                    </div>
                                    @if ($isTeacher)<button type="button" wire:click="deleteMaterial({{ $m->id }})" wire:confirm="Hapus materi ini?" class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Hapus"><x-icon name="x" class="h-4 w-4" /></button>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="card card-body text-sm text-slate-500">Belum ada materi.</div>
            @endforelse
        </div>
    @endif

    {{-- ================= TUGAS ================= --}}
    @if ($tab === 'tugas')
        @if ($isTeacher)
            <div class="mb-4"><button type="button" wire:click="$set('openForm', 'assignment')" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat tugas</button></div>
        @endif
        <div class="card">
            <ul class="divide-y divide-slate-100">
                @forelse ($assignments as $a)
                    @php $mine = $mySubmissions[$a->id] ?? null; @endphp
                    <li><a href="{{ route('assignments.show', $a) }}" wire:navigate class="flex flex-wrap items-center gap-4 px-5 py-4 hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">{{ $a->title }}</div>
                            <div class="text-sm {{ $a->due_at->isPast() ? 'text-slate-500' : 'text-slate-600' }}">Batas {{ $a->due_at->translatedFormat('l, j M Y H:i') }}{{ $a->allow_late ? ' · boleh terlambat' : '' }}</div>
                        </div>
                        @if ($isTeacher)
                            <span class="text-sm text-slate-600">{{ $a->submissions_count }}/{{ $memberCount }} terkumpul</span>
                            @if ($a->ungraded_count)<span class="badge bg-amber-100 text-amber-800">{{ $a->ungraded_count }} belum dinilai</span>@endif
                        @else
                            @if ($mine?->graded_at)<span class="badge bg-emerald-100 text-emerald-800">Nilai {{ Format::decimal($mine->score, 0) }}/{{ $a->max_score }}</span>
                            @elseif ($mine)<span class="badge bg-sky-100 text-sky-800">Terkumpul{{ $mine->is_late ? ' (terlambat)' : '' }}</span>
                            @elseif ($a->isClosed())<span class="badge bg-rose-100 text-rose-700">Tidak mengumpulkan</span>
                            @else<span class="badge bg-amber-100 text-amber-800">Belum dikerjakan</span>@endif
                        @endif
                        <x-icon name="chevron-right" class="h-4 w-4 text-slate-400" />
                    </a></li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada tugas.</li>
                @endforelse
            </ul>
        </div>
    @endif

    {{-- ================= KUIS ================= --}}
    @if ($tab === 'kuis')
        @if ($isTeacher)
            <div class="mb-4"><button type="button" wire:click="$set('openForm', 'quiz')" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat kuis</button></div>
        @endif
        <div class="card">
            <ul class="divide-y divide-slate-100">
                @forelse ($quizzes as $q)
                    @php $attempt = $q->attempts->first(); @endphp
                    <li class="flex flex-wrap items-center gap-4 px-5 py-4" wire:key="q-{{ $q->id }}">
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">{{ $q->title }} @unless ($q->is_published)<span class="badge bg-slate-100 text-slate-600">Draf</span>@endunless</div>
                            <div class="text-sm text-slate-500">{{ $q->opens_at->format('d/m H:i') }} – {{ $q->closes_at->format('d/m/Y H:i') }} · {{ $q->duration_minutes }} menit · {{ $q->questions_count }} soal</div>
                        </div>
                        @if ($isTeacher)
                            <span class="text-sm text-slate-600">{{ $q->attempts_count }} mengerjakan</span>
                            <a href="{{ route('quizzes.edit', $q) }}" wire:navigate class="btn-secondary btn-sm">Kelola soal</a>
                        @elseif ($attempt?->finished_at)
                            <span class="badge bg-emerald-100 text-emerald-800">Selesai{{ $q->show_result ? ' · nilai '.Format::decimal($attempt->score, 0) : '' }}</span>
                        @elseif ($q->isOpen())
                            <a href="{{ route('quizzes.take', $q) }}" wire:navigate class="btn-primary btn-sm">{{ $attempt ? 'Lanjutkan' : 'Kerjakan' }}</a>
                        @else
                            <span class="text-sm text-slate-500">{{ $q->opens_at->isFuture() ? 'Belum dibuka' : 'Sudah ditutup' }}</span>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada kuis.</li>
                @endforelse
            </ul>
        </div>
    @endif

    {{-- ================= FORUM ================= --}}
    @if ($tab === 'forum')
        <div class="mb-4"><button type="button" wire:click="$set('openForm', 'thread')" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Mulai diskusi</button></div>
        <div class="card">
            <ul class="divide-y divide-slate-100">
                @forelse ($threads as $t)
                    <li><a href="{{ route('threads.show', $t) }}" wire:navigate class="flex items-center gap-4 px-5 py-4 hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">@if ($t->is_pinned)<span class="badge bg-amber-100 text-amber-800">Disematkan</span> @endif{{ $t->title }}</div>
                            <div class="text-sm text-slate-500">{{ $t->user->name }} · aktivitas terakhir {{ $t->last_activity_at->diffForHumans() }}</div>
                        </div>
                        <span class="text-sm text-slate-500">{{ $t->posts_count }} balasan</span>
                    </a></li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada diskusi.</li>
                @endforelse
            </ul>
        </div>
    @endif

    {{-- ================= PESERTA ================= --}}
    @if ($tab === 'peserta')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>NIM</th><th>Nama</th><th>Email</th>@if ($isTeacher)<th></th>@endif</tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @forelse ($members as $m)
                            <tr><td class="font-mono text-xs">{{ $m->identity_number }}</td><td>{{ $m->name }}</td><td class="text-sm text-slate-500">{{ $m->email }}</td>
                                @if ($isTeacher)<td class="text-right"><button type="button" wire:click="removeMember({{ $m->id }})" wire:confirm="Keluarkan {{ $m->name }} dari kelas?" class="btn-secondary btn-sm text-rose-600">Keluarkan</button></td>@endif</tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada peserta.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($isTeacher)
                <form wire:submit="addMembers" class="card card-body space-y-3 self-start">
                    <div class="font-semibold">Tambah peserta</div>
                    <textarea wire:model="nims" rows="4" class="input font-mono text-sm" placeholder="Tempel daftar NIM, pisahkan dengan spasi, koma, atau baris baru"></textarea>
                    <button type="submit" class="btn-primary w-full">Tambahkan</button>
                    <p class="text-xs text-slate-500">Mahasiswa juga bisa bergabung sendiri dengan kode kelas <span class="font-mono font-semibold">{{ $c->enrollment_key }}</span>.</p>
                </form>
            @endif
        </div>
    @endif

    {{-- ================= NILAI ================= --}}
    @if ($tab === 'nilai')
        @php $assignmentCols = $assignments; $quizCols = $quizzes; @endphp
        <div class="card">
            @if ($isTeacher)
                <div class="flex justify-end border-b border-slate-200 p-3"><a href="{{ route('classes.export', $c) }}" class="btn-secondary btn-sm">Ekspor Excel</a></div>
            @endif
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>Mahasiswa</th>
                        @foreach ($assignmentCols as $a)<th class="text-right" title="{{ $a->title }}">T{{ $loop->iteration }}</th>@endforeach
                        @foreach ($quizCols as $q)<th class="text-right" title="{{ $q->title }}">K{{ $loop->iteration }}</th>@endforeach
                        <th class="text-right">Rata-rata</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($gradebook->filter(fn ($r) => $isTeacher || $r['user']->id === $user->id) as $row)
                        <tr>
                            <td>{{ $row['user']->name }}<div class="font-mono text-xs text-slate-500">{{ $row['user']->identity_number }}</div></td>
                            @foreach ($assignmentCols as $a)<td class="text-right tabular-nums">{{ $row['assignments'][$a->id] !== null ? Format::decimal($row['assignments'][$a->id], 0) : '—' }}</td>@endforeach
                            @foreach ($quizCols as $q)<td class="text-right tabular-nums">{{ $row['quizzes'][$q->id] !== null ? Format::decimal($row['quizzes'][$q->id], 0) : '—' }}</td>@endforeach
                            <td class="text-right font-semibold tabular-nums">{{ $row['average'] !== null ? Format::decimal($row['average'], 1) : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-5 py-2 text-xs text-slate-500">T = tugas (skala 100), K = kuis. Rata-rata dari nilai yang sudah ada.</div>
        </div>
    @endif

    {{-- ================= FORMULIR ================= --}}
    <x-modal :show="$openForm === 'material'" title="Tambah materi" close="$set('openForm', null)">
        <form wire:submit="saveMaterial" class="grid gap-4 sm:grid-cols-4">
            <div><label class="label" for="mw">Pertemuan</label><input id="mw" type="number" min="1" max="16" wire:model="material.week" class="input">@error('material.week')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-3"><label class="label" for="mt">Judul</label><input id="mt" wire:model="material.title" class="input">@error('material.title')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-4"><label class="label" for="mk">Jenis</label>
                <select id="mk" wire:model.live="material.kind" class="input"><option value="text">Teks / catatan</option><option value="link">Tautan (video, slide daring)</option><option value="file">Berkas (PDF, PPT, dll.)</option></select></div>
            <div class="sm:col-span-4">
                @if ($material['kind'] === 'text')<label class="label" for="mb">Isi</label><textarea id="mb" wire:model="material.body" rows="6" class="input"></textarea>@error('material.body')<p class="error">{{ $message }}</p>@enderror
                @elseif ($material['kind'] === 'link')<label class="label" for="mu">Tautan</label><input id="mu" type="url" wire:model="material.url" class="input" placeholder="https://">@error('material.url')<p class="error">{{ $message }}</p>@enderror
                @else<label class="label" for="mf">Berkas (maks. 10 MB)</label><input id="mf" type="file" wire:model="materialFile" class="block w-full text-sm">@error('materialFile')<p class="error">{{ $message }}</p>@enderror @endif
            </div>
            <div class="flex justify-end gap-2 sm:col-span-4"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'assignment'" title="Buat tugas" close="$set('openForm', null)">
        <form wire:submit="saveAssignment" class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label" for="at">Judul</label><input id="at" wire:model="assignment.title" class="input">@error('assignment.title')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label" for="ai">Petunjuk</label><textarea id="ai" wire:model="assignment.instructions" rows="5" class="input"></textarea>@error('assignment.instructions')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="ad">Batas waktu</label><input id="ad" type="datetime-local" wire:model="assignment.due_at" class="input">@error('assignment.due_at')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="am">Nilai maksimal</label><input id="am" type="number" wire:model="assignment.max_score" class="input"></div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model="assignment.allow_late" class="rounded border-slate-300"> Terima pengumpulan terlambat (ditandai terlambat)</label>
            <div class="flex justify-end gap-2 sm:col-span-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'quiz'" title="Buat kuis" close="$set('openForm', null)">
        <form wire:submit="saveQuiz" class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label" for="qt">Judul</label><input id="qt" wire:model="quiz.title" class="input">@error('quiz.title')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="qo">Dibuka</label><input id="qo" type="datetime-local" wire:model="quiz.opens_at" class="input">@error('quiz.opens_at')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="qc">Ditutup</label><input id="qc" type="datetime-local" wire:model="quiz.closes_at" class="input">@error('quiz.closes_at')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="qd">Durasi (menit)</label><input id="qd" type="number" wire:model="quiz.duration_minutes" class="input">@error('quiz.duration_minutes')<p class="error">{{ $message }}</p>@enderror</div>
            <p class="self-end text-xs text-slate-500">Setelah disimpan, Anda diarahkan ke halaman soal. Kuis baru terlihat mahasiswa setelah diterbitkan.</p>
            <div class="flex justify-end gap-2 sm:col-span-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Lanjut isi soal</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'thread'" title="Mulai diskusi" close="$set('openForm', null)">
        <form wire:submit="saveThread" class="space-y-4">
            <div><label class="label" for="tt">Judul</label><input id="tt" wire:model="thread.title" class="input">@error('thread.title')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="tb">Isi</label><textarea id="tb" wire:model="thread.body" rows="5" class="input"></textarea>@error('thread.body')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="flex justify-end gap-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Kirim</button></div>
        </form>
    </x-modal>
</div>
