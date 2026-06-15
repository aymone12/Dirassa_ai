<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'exam_id', 'student_id', 'mock_exam_id', 'attempt_number', 'status', 'started_at', 'submitted_at', 'expires_at', 'time_spent_seconds', 'total_score', 'score_out_of_20', 'auto_score', 'manual_score', 'manual_score_pending', 'needs_review', 'score_breakdown', 'violations_count', 'report_pdf_path'])]
class ExamAttempt extends Model
{
    use HasFactory, SoftDeletes;

    protected $appends = ['duration_formatted', 'score_on20'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function mockExam(): BelongsTo
    {
        return $this->belongsTo(MockExam::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAttemptAnswer::class);
    }

    public function examAnswers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'attempt_id');
    }

    public function competencyScores(): HasMany
    {
        return $this->hasMany(ExamCompetencyScore::class);
    }

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'expires_at' => 'datetime',
            'time_spent_seconds' => 'integer',
            'total_score' => 'float',
            'score_out_of_20' => 'float',
            'auto_score' => 'float',
            'manual_score' => 'float',
            'manual_score_pending' => 'boolean',
            'needs_review' => 'boolean',
            'score_breakdown' => 'array',
            'violations_count' => 'integer',
        ];
    }

    public function getDurationFormattedAttribute(): string
    {
        $seconds = max((int) $this->time_spent_seconds, 0);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return "{$hours}h {$minutes}min";
    }

    public function getScoreOn20Attribute(): ?float
    {
        $score = $this->total_score ?? $this->score_out_of_20;

        return $score === null ? null : round((float) $score, 2);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
