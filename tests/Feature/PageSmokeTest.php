<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error untuk setiap akun contoh, dengan data contoh lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['kampus.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_setiap_menu_terbuka_untuk_setiap_akun_contoh(): void
    {
        foreach (array_keys(config('kampus.quick_accounts')) as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user);
            foreach (Navigation::visibleFor($user) as $items) {
                foreach ($items as $item) {
                    $response = $this->get(route($item['route']));
                    $this->assertSame(200, $response->status(), "{$email} → {$item['route']}: ".($response->exception?->getMessage() ?? ''));
                }
            }
        }
    }

    public function test_halaman_kelas_untuk_dosen_dan_mahasiswa(): void
    {
        foreach (['dosen@kampus.test', 'mahasiswa@kampus.test'] as $email) {
            $this->actingAs(User::where('email', $email)->first());
            foreach (\App\Models\Classroom::all()->filter(fn ($c) => $c->canView(auth()->user())) as $c) {
                foreach (['materi', 'tugas', 'kuis', 'forum', 'peserta', 'nilai'] as $tab) {
                    $this->get(route('classes.show', ['classroom' => $c, 'tab' => $tab]))->assertOk();
                }
            }
            foreach (\App\Models\Assignment::all()->filter(fn ($a) => $a->classroom->canView(auth()->user())) as $a) {
                $this->get(route('assignments.show', $a))->assertOk();
            }
            foreach (\App\Models\ForumThread::all() as $t) {
                $this->get(route('threads.show', $t))->assertOk();
            }
        }
        $this->actingAs(User::where('email', 'dosen@kampus.test')->first())->get(route('quizzes.edit', \App\Models\Quiz::first()))->assertOk();
        $this->actingAs(User::where('email', 'mahasiswa@kampus.test')->first())->get(route('quizzes.take', \App\Models\Quiz::first()))->assertOk()->assertSee('dijawab');
    }

    public function test_website_publik(): void
    {
        $this->get('/')->assertOk()->assertSee('Cara memakai');
        $this->get('/pengumuman')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }
}
