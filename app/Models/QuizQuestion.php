<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizQuestion extends Model
{
    protected $fillable = ['quiz_id', 'text', 'options', 'correct', 'points', 'position'];

    protected function casts(): array
    {
        return ['options' => 'array', 'correct' => 'integer', 'points' => 'integer'];
    }
}
