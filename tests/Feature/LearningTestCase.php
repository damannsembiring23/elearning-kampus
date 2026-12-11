<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

abstract class LearningTestCase extends KampusTestCase
{
    protected User $dosen;

    protected User $mhs;

    protected Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dosen = $this->person('Dosen Uji', '0101010101', 'dosen');
        $this->mhs = $this->person('Mahasiswa Uji', '2557201001', 'mahasiswa');
        $course = Course::create(['study_program_id' => StudyProgram::where('code', '57201')->value('id'), 'code' => 'SI301', 'name' => 'Pemrograman Web', 'sks' => 3]);
        $this->classroom = Classroom::create(['course_id' => $course->id, 'lecturer_id' => $this->dosen->id, 'name' => 'A', 'term' => '2026/2027 Ganjil', 'enrollment_key' => 'WEB3A1']);
        $this->classroom->members()->attach($this->mhs->id);
    }

    protected function person(string $name, string $number, string $role): User
    {
        $u = User::create(['name' => $name, 'email' => $number.'@kampus.test', 'identity_number' => $number, 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }
}
