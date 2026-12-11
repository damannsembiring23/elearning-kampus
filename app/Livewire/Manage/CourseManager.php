<?php

namespace App\Livewire\Manage;

use App\Livewire\Core\ResourceManager;
use App\Models\Course;
use App\Models\StudyProgram;
use Illuminate\Validation\Rule;

class CourseManager extends ResourceManager
{
    protected function model(): string
    {
        return Course::class;
    }

    protected function heading(): string
    {
        return 'Mata kuliah';
    }

    protected function permission(): string
    {
        return 'classes.manage';
    }

    protected function relations(): array
    {
        return ['studyProgram'];
    }

    protected function searchable(): array
    {
        return ['code', 'name'];
    }

    protected function defaultSort(): string
    {
        return 'code';
    }

    protected function columns(): array
    {
        return ['code' => ['label' => 'Kode'], 'name' => ['label' => 'Mata kuliah'], 'sks' => ['label' => 'SKS'], 'studyProgram.name' => ['label' => 'Prodi']];
    }

    protected function fields(): array
    {
        return [
            'code' => ['label' => 'Kode', 'rules' => ['required', 'string', 'max:15', Rule::unique('courses', 'code')->ignore($this->editingId)]],
            'name' => ['label' => 'Nama', 'rules' => ['required', 'string', 'max:150']],
            'study_program_id' => ['label' => 'Program studi', 'type' => 'select', 'options' => StudyProgram::orderBy('name')->get()->pluck('full_name', 'id')->all(), 'rules' => ['required', 'exists:study_programs,id']],
            'sks' => ['label' => 'SKS', 'type' => 'number', 'default' => 3, 'rules' => ['required', 'integer', 'between:1,6']],
            'description' => ['label' => 'Deskripsi', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:2000']],
        ];
    }
}
