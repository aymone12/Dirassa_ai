<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'plan_date', 'morning_session', 'afternoon_session', 'evening_session', 'is_ai_generated', 'completion_percent', 'notes'])]
class StudyPlan extends Model
{
    use HasFactory;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
            'morning_session' => 'array',
            'afternoon_session' => 'array',
            'evening_session' => 'array',
            'is_ai_generated' => 'boolean',
            'completion_percent' => 'integer',
        ];
    }
}
