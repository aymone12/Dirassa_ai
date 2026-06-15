<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['attempt_id', 'question_number', 'part_number', 'question_label', 'answer_text', 'points_awarded', 'max_points', 'is_auto_graded', 'is_correct', 'time_spent_seconds', 'flagged_for_review'])]
class ExamAnswer extends Model
{
    use HasFactory;

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('flagged_for_review', true);
    }

    protected function casts(): array
    {
        return [
            'question_number' => 'integer',
            'part_number' => 'integer',
            'points_awarded' => 'float',
            'max_points' => 'float',
            'is_auto_graded' => 'boolean',
            'is_correct' => 'boolean',
            'time_spent_seconds' => 'integer',
            'flagged_for_review' => 'boolean',
        ];
    }
}
