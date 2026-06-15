<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'subject',
    'subject_key',
    'chapter',
    'session_number',
    'lesson_id',
    'title',
    'type',
    'status',
    'scheduled_for',
    'scheduled_start',
    'scheduled_end',
    'video_id',
    'video_title',
    'video_embed_url',
    'completed_at',
    'metadata',
])]
class StudentLearningSession extends Model
{
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'scheduled_for' => 'date',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
