<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_id', 'type', 'question', 'question_ar', 'options', 'correct_answer', 'explanation', 'explanation_ar', 'points', 'difficulty', 'time_limit_seconds', 'sort_order'])]
class Exercise extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(StudentResult::class);
    }

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'points' => 'integer',
            'time_limit_seconds' => 'integer',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
