<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $fillable = ['classroom_id', 'week', 'title', 'kind', 'body', 'url', 'file_path', 'file_name', 'is_published'];

    protected function casts(): array
    {
        return ['week' => 'integer', 'is_published' => 'boolean'];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
