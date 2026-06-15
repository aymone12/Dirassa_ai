<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'lesson_id',
    'subject',
    'lesson_title',
    'score_percentage',
    'points_earned',
    'answers',
    'score_result',
    'completed_at',
])]
class PlannerQuizAttempt extends Model
{
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'score_result' => 'array',
            'completed_at' => 'datetime',
            'score_percentage' => 'integer',
            'points_earned' => 'integer',
        ];
    }
}
