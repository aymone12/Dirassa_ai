<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'lesson_id',
    'video_id',
    'video_position_sec',
    'duration_seconds',
    'watched_seconds',
    'max_position_seconds',
    'status',
    'minutes_studied',
    'focus_percentage',
    'inactive_seconds',
    'tab_switch_count',
    'skip_attempts',
    'started_at',
    'completed_at',
    'quiz_unlocked_at',
])]
class LessonProgress extends Model
{
    use HasFactory;

    protected $table = 'lesson_progress';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'video_position_sec' => 'integer',
            'duration_seconds' => 'integer',
            'watched_seconds' => 'integer',
            'max_position_seconds' => 'integer',
            'minutes_studied' => 'integer',
            'focus_percentage' => 'integer',
            'inactive_seconds' => 'integer',
            'tab_switch_count' => 'integer',
            'skip_attempts' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'quiz_unlocked_at' => 'datetime',
        ];
    }
}
