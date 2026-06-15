<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['exam_attempt_id', 'mock_exam_question_id', 'answer_text', 'time_spent_seconds', 'is_auto_graded', 'is_correct', 'points_awarded', 'needs_manual_review', 'reviewer_notes'])]
class ExamAttemptAnswer extends Model
{
    use HasFactory;

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(MockExamQuestion::class, 'mock_exam_question_id');
    }

    protected function casts(): array
    {
        return [
            'time_spent_seconds' => 'integer',
            'is_auto_graded' => 'boolean',
            'is_correct' => 'boolean',
            'points_awarded' => 'float',
            'needs_manual_review' => 'boolean',
        ];
    }
}
