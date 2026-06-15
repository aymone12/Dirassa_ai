<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'readiness_score', 'exercise_component', 'exam_component', 'mastery_component', 'activity_component', 'course_component', 'metadata', 'calculated_at'])]
class StudentReadinessSnapshot extends Model
{
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'readiness_score' => 'integer',
            'exercise_component' => 'float',
            'exam_component' => 'float',
            'mastery_component' => 'float',
            'activity_component' => 'float',
            'course_component' => 'float',
            'metadata' => 'array',
            'calculated_at' => 'datetime',
        ];
    }
}
