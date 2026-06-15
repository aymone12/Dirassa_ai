<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subject_id', 'competency', 'national_avg_score', 'national_avg_time_seconds', 'exam_year'])]
class ExamNationalBenchmark extends Model
{
    use HasFactory;

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    protected function casts(): array
    {
        return [
            'national_avg_score' => 'float',
            'national_avg_time_seconds' => 'integer',
            'exam_year' => 'integer',
        ];
    }
}
