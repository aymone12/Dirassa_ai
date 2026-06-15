<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['parent_user_id', 'student_id', 'weekly_study_minutes', 'minimum_average_score', 'weekly_exercises_target', 'alert_on_inactivity', 'subject_targets', 'active_from'])]
class ParentStudyGoal extends Model
{
    use HasFactory;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'weekly_study_minutes' => 'integer',
            'minimum_average_score' => 'integer',
            'weekly_exercises_target' => 'integer',
            'alert_on_inactivity' => 'boolean',
            'subject_targets' => 'array',
            'active_from' => 'datetime',
        ];
    }
}
