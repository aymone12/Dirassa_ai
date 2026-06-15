<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject_id', 'academic_level', 'exam_type', 'track', 'title', 'description', 'duration_seconds', 'total_points', 'national_average', 'layout_json', 'is_published', 'is_premium'])]
class MockExam extends Model
{
    use HasFactory;

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(MockExamPart::class)->orderBy('sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'total_points' => 'float',
            'national_average' => 'float',
            'layout_json' => 'array',
            'is_published' => 'boolean',
            'is_premium' => 'boolean',
        ];
    }
}
