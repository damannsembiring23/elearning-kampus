<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $fillable = ['classroom_id', 'title', 'instructions', 'due_at', 'allow_late', 'max_score'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'allow_late' => 'boolean', 'max_score' => 'integer'];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function isClosed(): bool
    {
        return now()->gt($this->due_at) && ! $this->allow_late;
    }
}
