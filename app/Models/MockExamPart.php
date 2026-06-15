<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['mock_exam_id', 'part_number', 'title', 'instructions', 'points_max', 'sort_order'])]
class MockExamPart extends Model
{
    use HasFactory;

    public function mockExam(): BelongsTo
    {
        return $this->belongsTo(MockExam::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(MockExamQuestion::class)->orderBy('sort_order');
    }

    protected function casts(): array
    {
        return [
            'part_number' => 'integer',
            'points_max' => 'float',
            'sort_order' => 'integer',
        ];
    }
}
