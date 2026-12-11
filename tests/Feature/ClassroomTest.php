<?php

namespace Tests\Feature;

use App\Livewire\Learning\AssignmentShow;
use App\Livewire\Learning\ClassRoomPage;
use App\Livewire\Learning\MyClasses;
use App\Livewire\Learning\QuizEditor;
use App\Livewire\Learning\QuizTake;
use App\Livewire\Learning\ThreadShow;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Submission;
use App\Services\LearningService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class ClassroomTest extends LearningTestCase
{
    public function test_mahasiswa_bergabung_dengan_kode_kelas(): void
    {
        $other = $this->person('Baru', '2557201099', 'mahasiswa');

        Livewire::actingAs($other)->test(MyClasses::class)->set('key', 'web3a1')->call('join')->assertRedirect(route('classes.show', $this->classroom));
        $this->assertTrue($this->classroom->isMember($other));

        Livewire::actingAs($other)->test(MyClasses::class)->set('key', 'SALAH1')->call('join')
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'tidak ditemukan'));
    }

    public function test_bukan_peserta_tidak_bisa_membuka_kelas(): void
    {
        $outsider = $this->person('Luar', '2557201098', 'mahasiswa');
        $this->actingAs($outsider)->get(route('classes.show', $this->classroom))->assertForbidden();
        $this->actingAs($this->mhs)->get(route('classes.show', $this->classroom))->assertOk()->assertSee('Pemrograman Web');
    }

    public function test_dosen_mengunggah_materi_berkas_dan_mahasiswa_mengunduhnya(): void
    {
        Livewire::actingAs($this->dosen)->test(ClassRoomPage::class, ['classroom' => $this->classroom])
            ->set('material.week', 2)->set('material.title', 'Slide HTML')->set('material.kind', 'file')
            ->set('materialFile', UploadedFile::fake()->create('slide.pdf', 200, 'application/pdf'))
            ->call('saveMaterial')->assertHasNoErrors();

        $m = $this->classroom->materials()->first();
        $this->actingAs($this->mhs)->get(route('materials.download', $m))->assertOk();

        Livewire::actingAs($this->mhs)->test(ClassRoomPage::class, ['classroom' => $this->classroom])
            ->call('saveMaterial')->assertForbidden();
    }

    public function test_pengumpulan_tugas_terlambat_dan_penilaian(): void
    {
        $a = $this->classroom->assignments()->create(['title' => 'Tugas 1', 'instructions' => 'Kerjakan', 'due_at' => now()->addDay(), 'max_score' => 100]);

        Livewire::actingAs($this->mhs)->test(AssignmentShow::class, ['assignment' => $a])
            ->set('text', 'Jawaban saya')->set('file', UploadedFile::fake()->create('tugas.pdf', 100, 'application/pdf'))
            ->call('submit')->assertDispatched('notify');
        $sub = Submission::firstOrFail();
        $this->assertFalse($sub->is_late);

        Livewire::actingAs($this->dosen)->test(AssignmentShow::class, ['assignment' => $a])
            ->set("grades.{$sub->id}.score", 120)->call('grade', $sub->id)->assertDispatched('notify', fn ($n, $p) => ($p['type'] ?? '') === 'error')
            ->set("grades.{$sub->id}.score", 88)->set("grades.{$sub->id}.feedback", 'Bagus')->call('grade', $sub->id);
        $this->assertSame(88.0, $sub->fresh()->score);

        $this->expectExceptionMessage('sudah dinilai');
        app(LearningService::class)->submit($a, $this->mhs, 'ubah', null);
    }

    public function test_tugas_tertutup_setelah_batas_kecuali_boleh_terlambat(): void
    {
        $closed = $this->classroom->assignments()->create(['title' => 'Tutup', 'instructions' => 'x', 'due_at' => now()->subHour()]);
        $late = $this->classroom->assignments()->create(['title' => 'Boleh telat', 'instructions' => 'x', 'due_at' => now()->subHour(), 'allow_late' => true]);

        $this->assertTrue(app(LearningService::class)->submit($late, $this->mhs, 'jawab', null)->is_late);
        $this->expectExceptionMessage('sudah lewat');
        app(LearningService::class)->submit($closed, $this->mhs, 'jawab', null);
    }

    public function test_kuis_berwaktu_dinilai_otomatis_dan_hanya_sekali(): void
    {
        $quiz = Quiz::create(['classroom_id' => $this->classroom->id, 'title' => 'Kuis 1', 'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'duration_minutes' => 10]);

        Livewire::actingAs($this->dosen)->test(QuizEditor::class, ['quiz' => $quiz])
            ->call('togglePublish')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'minimal satu soal'))
            ->set('text', '2 + 2 = ?')->set('options', ['3', '4', '5', ''])->set('correct', '1')->call('addQuestion')
            ->set('text', 'Ibu kota Indonesia?')->set('options', ['Jakarta', 'Bandung', '', ''])->set('correct', '0')->call('addQuestion')
            ->call('togglePublish');
        $this->assertTrue($quiz->fresh()->is_published);
        [$q1, $q2] = $quiz->questions()->get()->all();

        $component = Livewire::actingAs($this->mhs)->test(QuizTake::class, ['quiz' => $quiz->fresh()]);
        $component->set("answers.{$q1->id}", '1')->set("answers.{$q2->id}", '1')->call('finish');

        $attempt = QuizAttempt::firstOrFail();
        $this->assertSame(50.0, $attempt->score);
        $this->assertNotNull($attempt->finished_at);

        $this->expectExceptionMessage('Waktu kuis sudah habis');
        app(LearningService::class)->answer($attempt, $q2->id, 0);
    }

    public function test_kuis_selesai_otomatis_saat_waktu_habis(): void
    {
        $quiz = Quiz::create(['classroom_id' => $this->classroom->id, 'title' => 'Kuis', 'opens_at' => now()->subHour(), 'closes_at' => now()->addHours(2), 'duration_minutes' => 10, 'is_published' => true]);
        $q = $quiz->questions()->create(['text' => 'A?', 'options' => ['A', 'B'], 'correct' => 0]);
        $service = app(LearningService::class);
        $attempt = $service->startQuiz($quiz, $this->mhs);
        $service->answer($attempt, $q->id, 0);

        $this->travel(11)->minutes();
        $attempt = $service->startQuiz($quiz, $this->mhs);
        $this->assertNotNull($attempt->finished_at);
        $this->assertSame(100.0, $attempt->score);
        $this->assertTrue($attempt->finished_at->lte($attempt->deadline_at));
    }

    public function test_forum_dan_rekap_nilai(): void
    {
        $thread = app(LearningService::class)->postThread($this->classroom, $this->mhs, 'Tanya', 'Bagaimana?');
        Livewire::actingAs($this->dosen)->test(ThreadShow::class, ['thread' => $thread])->set('body', 'Begini caranya.')->call('reply');
        $this->assertSame(1, $thread->posts()->count());

        $a = $this->classroom->assignments()->create(['title' => 'T', 'instructions' => 'x', 'due_at' => now()->addDay(), 'max_score' => 50]);
        $sub = app(LearningService::class)->submit($a, $this->mhs, 'ok', null);
        app(LearningService::class)->grade($sub, $this->dosen, 40, null);

        $row = app(LearningService::class)->gradebook($this->classroom)->first();
        $this->assertSame(80.0, $row['assignments'][$a->id]);
        $this->actingAs($this->dosen)->get(route('classes.export', $this->classroom))->assertOk();
        $this->actingAs($this->mhs)->get(route('classes.export', $this->classroom))->assertForbidden();
    }
}
