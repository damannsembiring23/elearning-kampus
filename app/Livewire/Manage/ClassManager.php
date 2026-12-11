<?php

namespace App\Livewire\Manage;

use App\Livewire\Core\ResourceManager;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ClassManager extends ResourceManager
{
    protected function model(): string
    {
        return Classroom::class;
    }

    protected function heading(): string
    {
        return 'Semua kelas';
    }

    protected function subheading(): ?string
    {
        return 'Kode kelas dibuat otomatis; bagikan ke mahasiswa agar bisa bergabung sendiri.';
    }

    protected function permission(): string
    {
        return 'classes.manage';
    }

    protected function relations(): array
    {
        return ['course', 'lecturer'];
    }

    protected function searchable(): array
    {
        return ['course.name', 'term', 'lecturer.name'];
    }

    protected function defaultSort(): string
    {
        return 'term';
    }

    protected function columns(): array
    {
        return [
            'course.name' => ['label' => 'Mata kuliah'],
            'name' => ['label' => 'Kelas', 'format' => 'link', 'route' => 'classes.show'],
            'term' => ['label' => 'Periode'],
            'lecturer.name' => ['label' => 'Dosen'],
            'enrollment_key' => ['label' => 'Kode kelas'],
            'is_archived' => ['label' => 'Diarsipkan', 'sortable' => false],
        ];
    }

    public function cell(Model $row, string $key, array $column): string
    {
        return $key === 'is_archived' ? ($row->is_archived ? 'Ya' : '—') : parent::cell($row, $key, $column);
    }

    protected function fields(): array
    {
        return [
            'course_id' => ['label' => 'Mata kuliah', 'type' => 'select', 'options' => Course::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => $c->code.' — '.$c->name])->all(), 'rules' => ['required', 'exists:courses,id']],
            'name' => ['label' => 'Nama kelas', 'default' => 'A', 'rules' => ['required', 'string', 'max:10']],
            'lecturer_id' => ['label' => 'Dosen pengampu', 'type' => 'select', 'options' => User::role('dosen')->orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['required', 'exists:users,id']],
            'term' => ['label' => 'Periode', 'default' => (now()->month >= 8 ? now()->year.'/'.(now()->year + 1).' Ganjil' : (now()->year - 1).'/'.now()->year.' Genap'), 'rules' => ['required', 'string', 'max:30']],
            'schedule' => ['label' => 'Jadwal & ruang', 'rules' => ['nullable', 'string', 'max:150'], 'span' => 2],
            'is_archived' => ['label' => 'Arsipkan (kelas selesai)', 'type' => 'checkbox', 'rules' => ['boolean']],
        ];
    }

    protected function beforeSave(array $data): array
    {
        if ($this->editingId === null) {
            do {
                $key = Str::upper(Str::random(6));
            } while (Classroom::where('enrollment_key', $key)->exists());
            $data['enrollment_key'] = $key;
        }

        return $data;
    }
}
