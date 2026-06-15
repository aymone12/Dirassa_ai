<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'course_id',
    'subject_id',
    'topic_key',
    'topic_label',
    'mastery_score',
    'repetitions',
    'ease_factor',
    'interval_days',
    'next_review_at',
    'last_reviewed_at',
    'high_score_streak',
    'low_score_streak',
    'recommended_difficulty',
    'mode',
    'remediation_meta',
])]
class TopicMastery extends Model
{
    use HasFactory;

    protected $table = 'topic_mastery';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    protected function casts(): array
    {
        return [
            'mastery_score' => 'integer',
            'repetitions' => 'integer',
            'ease_factor' => 'float',
            'interval_days' => 'integer',
            'next_review_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
            'high_score_streak' => 'integer',
            'low_score_streak' => 'integer',
            'remediation_meta' => 'array',
        ];
    }
}
