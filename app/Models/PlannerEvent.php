<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'user_id',
    'subject_id',
    'student_learning_session_id',
    'lesson_id',
    'course_id',
    'exercise_id',
    'exercise_set_id',
    'quiz_id',
    'event_type',
    'title',
    'start_time',
    'end_time',
    'status',
    'priority_score',
    'xp_reward',
    'progress_percent',
    'objectives',
    'resources',
    'metadata',
])]
class PlannerEvent extends Model
{
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function learningSession(): BelongsTo
    {
        return $this->belongsTo(StudentLearningSession::class, 'student_learning_session_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'priority_score' => 'decimal:1',
            'xp_reward' => 'integer',
            'progress_percent' => 'integer',
            'objectives' => 'array',
            'resources' => 'array',
            'metadata' => 'array',
        ];
    }
}
