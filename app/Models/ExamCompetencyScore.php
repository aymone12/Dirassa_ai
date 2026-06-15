<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['exam_attempt_id', 'competency', 'score', 'max_score', 'time_spent_seconds'])]
class ExamCompetencyScore extends Model
{
    use HasFactory;

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'max_score' => 'float',
            'time_spent_seconds' => 'integer',
        ];
    }
}
