<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['mock_exam_part_id', 'question_number', 'type', 'question', 'options', 'correct_answer', 'rubric', 'competency', 'points', 'auto_gradable', 'sort_order'])]
class MockExamQuestion extends Model
{
    use HasFactory;

    public function part(): BelongsTo
    {
        return $this->belongsTo(MockExamPart::class, 'mock_exam_part_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAttemptAnswer::class);
    }

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'rubric' => 'array',
            'points' => 'float',
            'auto_gradable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
