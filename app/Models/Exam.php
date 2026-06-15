<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject_id', 'title', 'description', 'pdf_url', 'correction_pdf_url', 'level', 'academic_level', 'track', 'exam_year', 'national_average', 'session', 'file_path', 'region', 'exam_type', 'downloads_count'])]
class Exam extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNotNull('title');
    }

    protected function casts(): array
    {
        return [
            'exam_year' => 'integer',
            'national_average' => 'float',
            'downloads_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
