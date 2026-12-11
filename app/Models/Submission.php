<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    protected $fillable = ['assignment_id', 'user_id', 'text', 'file_path', 'file_name', 'submitted_at', 'is_late', 'score', 'feedback', 'graded_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'is_late' => 'boolean', 'score' => 'float', 'graded_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
