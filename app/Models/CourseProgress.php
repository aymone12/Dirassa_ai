<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'course_id',
    'seconds_watched',
    'progress_percent',
    'is_video_completed',
    'last_watched_at',
])]
class CourseProgress extends Model
{
    use HasFactory;

    protected $table = 'course_progress';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    protected function casts(): array
    {
        return [
            'seconds_watched' => 'integer',
            'progress_percent' => 'integer',
            'is_video_completed' => 'boolean',
            'last_watched_at' => 'datetime',
        ];
    }
}
