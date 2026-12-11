<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    protected $fillable = ['quiz_id', 'user_id', 'question_order', 'answers', 'started_at', 'deadline_at', 'finished_at', 'score'];

    protected function casts(): array
    {
        return ['question_order' => 'array', 'answers' => 'array', 'started_at' => 'datetime', 'deadline_at' => 'datetime', 'finished_at' => 'datetime', 'score' => 'float'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRunning(): bool
    {
        return $this->finished_at === null && now()->lt($this->deadline_at);
    }
}
