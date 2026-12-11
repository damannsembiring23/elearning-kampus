<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu kelas kuliah daring: dosen pengampu + mahasiswa anggota. */
class Classroom extends Model
{
    use Auditable;

    protected $fillable = ['course_id', 'lecturer_id', 'name', 'term', 'schedule', 'enrollment_key', 'is_archived'];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'classroom_members')->withTimestamps();
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(ForumThread::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->course->name.' ('.$this->name.')';
    }

    public function isTeacher(?User $user): bool
    {
        return $user !== null && $user->id === $this->lecturer_id;
    }

    public function isMember(?User $user): bool
    {
        return $user !== null && $this->members()->whereKey($user->id)->exists();
    }

    /** Boleh melihat isi kelas: dosen, anggota, atau pengelola. */
    public function canView(?User $user): bool
    {
        return $this->isTeacher($user) || $this->isMember($user) || (bool) $user?->can('classes.manage');
    }
}
