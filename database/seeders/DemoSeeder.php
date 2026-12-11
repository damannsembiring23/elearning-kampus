<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\LearningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Data contoh e-learning (fiktif): 3 kelas, materi, tugas, kuis, forum, sebagian sudah dinilai. */
class DemoSeeder extends Seeder
{
    public function run(LearningService $service): void
    {
        mt_srand(11);
        UserSeeder::make('admin.elearning@kampus.test', 'Tim Pengelola E-Learning', 'admin-elearning');
        $dosen = $this->person('dosen@kampus.test', 'Sari Wulandari, S.Kom., M.T.I.', '0102029001', 'dosen');
        $dosen2 = $this->person('budi.hartono@kampus.test', 'Dr. Budi Hartono, M.Kom.', '0103038502', 'dosen');

        $names = ['Nadia Putri Siregar', 'Kevin Sitepu', 'Ahmad Fauzi', 'Bella Simanjuntak', 'Christian Tarigan', 'Dinda Ayu Lestari', 'Erwin Saragih', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Nasution', 'Irfan Hakim Lubis', 'Jessica Purba'];
        $students = collect($names)->map(fn ($n, $i) => $this->person($i === 0 ? 'mahasiswa@kampus.test' : null, $n, '2557201'.sprintf('%03d', $i + 1), 'mahasiswa'));

        $si = StudyProgram::where('code', '57201')->first();
        $term = now()->month >= 8 ? now()->year.'/'.(now()->year + 1).' Ganjil' : (now()->year - 1).'/'.now()->year.' Genap';
        $courses = [
            Course::create(['study_program_id' => $si->id, 'code' => 'SI301', 'name' => 'Pemrograman Web', 'sks' => 3, 'description' => 'HTML, CSS, JavaScript, dan framework backend.']),
            Course::create(['study_program_id' => $si->id, 'code' => 'SI303', 'name' => 'Basis Data Lanjut', 'sks' => 3, 'description' => 'Optimasi kueri, transaksi, indeks, dan basis data terdistribusi.']),
            Course::create(['study_program_id' => $si->id, 'code' => 'SI305', 'name' => 'Interaksi Manusia dan Komputer', 'sks' => 3, 'description' => 'Desain berpusat pada pengguna dan evaluasi kegunaan.']),
        ];
        $classes = [
            Classroom::create(['course_id' => $courses[0]->id, 'lecturer_id' => $dosen->id, 'name' => 'A', 'term' => $term, 'schedule' => 'Rabu 08.00–10.30, LAB-1', 'enrollment_key' => 'WEB3A1']),
            Classroom::create(['course_id' => $courses[1]->id, 'lecturer_id' => $dosen2->id, 'name' => 'A', 'term' => $term, 'schedule' => 'Kamis 08.00–10.30, A-202', 'enrollment_key' => 'BDL3A2']),
            Classroom::create(['course_id' => $courses[2]->id, 'lecturer_id' => $dosen->id, 'name' => 'A', 'term' => $term, 'schedule' => 'Jumat 08.00–10.30, A-201', 'enrollment_key' => 'IMK3A3']),
        ];
        foreach ($classes as $c) {
            $c->members()->sync($students->pluck('id'));
        }

        $web = $classes[0];
        foreach ([
            [1, 'Kontrak kuliah & rencana pembelajaran', 'text', "Penilaian: tugas 40%, kuis 20%, UTS 20%, UAS 20%.\nSetiap tugas dikumpulkan lewat e-learning sebelum batas waktu."],
            [1, 'Video: Bagaimana web bekerja', 'link', 'https://developer.mozilla.org/id/docs/Learn/Getting_started_with_the_web/How_the_Web_works'],
            [2, 'Slide HTML dasar', 'file', null],
            [3, 'Ringkasan CSS Flexbox & Grid', 'text', "Flexbox untuk tata letak satu arah (baris atau kolom).\nGrid untuk tata letak dua arah.\nGunakan gap, bukan margin, untuk jarak antar-item."],
            [4, 'Dokumentasi JavaScript DOM', 'link', 'https://developer.mozilla.org/id/docs/Web/API/Document_Object_Model'],
        ] as [$week, $title, $kind, $content]) {
            $m = $web->materials()->create(['week' => $week, 'title' => $title, 'kind' => $kind, 'body' => $kind === 'text' ? $content : null, 'url' => $kind === 'link' ? $content : null]);
            if ($kind === 'file') {
                Storage::disk('local')->put('materi/'.$web->id.'/html-dasar.pdf', \App\Support\Pdf::render('pdf.sample-document', ['title' => 'Slide HTML dasar']));
                $m->update(['file_path' => 'materi/'.$web->id.'/html-dasar.pdf', 'file_name' => 'html-dasar.pdf']);
            }
        }

        $t1 = $web->assignments()->create(['title' => 'Tugas 1: Halaman profil dengan HTML', 'instructions' => "Buat halaman profil diri dengan HTML semantik (header, main, section, footer).\nKumpulkan berkas .zip berisi index.html dan gambar.", 'due_at' => now()->subDays(10)->setTime(23, 59), 'max_score' => 100]);
        $t2 = $web->assignments()->create(['title' => 'Tugas 2: Tata letak responsif', 'instructions' => 'Ubah halaman profil Tugas 1 agar responsif di ponsel memakai Flexbox atau Grid. Lampirkan tangkapan layar tampilan ponsel dan desktop.', 'due_at' => now()->addDays(5)->setTime(23, 59), 'allow_late' => true, 'max_score' => 100]);

        foreach ($students as $i => $s) {
            if ($i >= 10) {
                continue;
            }
            \App\Models\Submission::create(['assignment_id' => $t1->id, 'user_id' => $s->id, 'text' => 'Terlampir tautan repositori: https://github.com/contoh/profil-'.($i + 1), 'submitted_at' => now()->subDays(11 + $i % 3), 'is_late' => false,
                'score' => $i < 8 ? mt_rand(70, 95) : null, 'feedback' => $i < 8 ? 'Struktur semantik sudah baik; perhatikan atribut alt pada gambar.' : null, 'graded_at' => $i < 8 ? now()->subDays(5) : null]);
            if ($i >= 1 && $i < 5) {
                \App\Models\Submission::create(['assignment_id' => $t2->id, 'user_id' => $s->id, 'text' => 'Versi responsif sudah diunggah ke repositori.', 'submitted_at' => now()->subDays(1), 'is_late' => false]);
            }
        }

        $quiz = $web->quizzes()->create(['title' => 'Kuis 1: HTML & CSS', 'opens_at' => now()->subDays(2), 'closes_at' => now()->addDays(3), 'duration_minutes' => 15, 'is_published' => true]);
        foreach ([
            ['Elemen HTML untuk navigasi utama situs adalah…', ['<nav>', '<menu>', '<header>', '<aside>'], 0],
            ['Properti CSS untuk membuat container flex adalah…', ['display: block', 'display: flex', 'position: flex', 'float: flex'], 1],
            ['Atribut yang wajib diisi pada <img> demi aksesibilitas adalah…', ['title', 'src saja', 'alt', 'width'], 2],
            ['Satuan CSS yang relatif terhadap ukuran font elemen root adalah…', ['em', 'px', 'rem', 'vh'], 2],
            ['Metode HTTP untuk mengirim data formulir yang mengubah data adalah…', ['GET', 'POST', 'HEAD', 'OPTIONS'], 1],
        ] as $pos => [$text, $options, $correct]) {
            $quiz->questions()->create(['text' => $text, 'options' => $options, 'correct' => $correct, 'points' => 1, 'position' => $pos]);
        }
        foreach ($students->slice(1, 6) as $s) {
            $attempt = $service->startQuiz($quiz, $s);
            foreach ($quiz->questions as $q) {
                $service->answer($attempt, $q->id, mt_rand(1, 100) <= 75 ? $q->correct : ($q->correct + 1) % 4);
            }
            $service->finishQuiz($attempt);
        }

        $thread = $service->postThread($web, $dosen, 'Tanya jawab Tugas 2', 'Silakan bertanya di sini bila ada yang belum jelas tentang Tugas 2. Pertanyaan yang sama cukup ditanyakan sekali.');
        $thread->update(['is_pinned' => true]);
        $service->reply($thread, $students[2], 'Bu, apakah boleh memakai framework CSS seperti Bootstrap?');
        $service->reply($thread, $dosen, 'Untuk tugas ini tidak boleh; tujuannya melatih Flexbox/Grid sendiri.');
        $t = $service->postThread($web, $students[4], 'Error gambar tidak muncul', 'Gambar saya tidak tampil padahal path-nya sudah benar. Ada yang pernah mengalami?');
        $service->reply($t, $students[5], 'Coba cek huruf besar-kecil nama berkasnya, server Linux membedakannya.');

        $classes[1]->materials()->create(['week' => 1, 'title' => 'Pengantar indeks dan rencana eksekusi', 'kind' => 'text', 'body' => 'Gunakan EXPLAIN untuk melihat rencana eksekusi kueri sebelum menambah indeks.']);
        $classes[1]->assignments()->create(['title' => 'Analisis EXPLAIN', 'instructions' => 'Jalankan EXPLAIN ANALYZE pada tiga kueri di modul, lalu usulkan indeks yang tepat.', 'due_at' => now()->addDays(8)->setTime(23, 59)]);

        Announcement::create(['title' => 'Panduan memakai e-learning untuk mahasiswa baru', 'category' => 'akademik', 'body' => "Masuk dengan akun kampus, lalu buka menu Kelas saya. Bila kelas belum muncul, minta kode kelas kepada dosen dan masukkan di kotak Gabung.\n\nTugas yang lewat batas waktu tidak bisa dikumpulkan kecuali dosen mengizinkan pengumpulan terlambat.", 'is_published' => true, 'published_at' => now()->subDays(20)]);
    }

    private function person(?string $email, string $name, string $number, string $role): User
    {
        $user = User::create(['name' => $name, 'email' => $email ?? $number.'@kampus.test', 'identity_number' => $number, 'password' => 'password', 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);

        return $user;
    }
}
