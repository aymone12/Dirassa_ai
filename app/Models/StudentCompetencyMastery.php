<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'subject_id', 'competency', 'mastery_score', 'latest_score', 'attempts_count', 'last_activity_at', 'metadata'])]
class StudentCompetencyMastery extends Model
{
    use HasFactory;

    protected $table = 'student_competency_mastery';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    protected function casts(): array
    {
        return [
            'mastery_score' => 'integer',
            'latest_score' => 'float',
            'attempts_count' => 'integer',
            'last_activity_at' => 'datetime',
            'metadata' => 'array',
        ];
    }
}
