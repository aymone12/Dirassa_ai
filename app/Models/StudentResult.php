<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'exercise_id', 'answer_submitted', 'is_correct', 'points_earned', 'time_taken_seconds', 'time_spent_seconds', 'violations_count', 'auto_submitted', 'attempt_number', 'completed_at'])]
class StudentResult extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'points_earned' => 'integer',
            'time_taken_seconds' => 'integer',
            'time_spent_seconds' => 'integer',
            'violations_count' => 'integer',
            'auto_submitted' => 'boolean',
            'attempt_number' => 'integer',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
