<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject_id', 'teacher_id', 'title', 'title_ar', 'description', 'youtube_link', 'thumbnail_url', 'pdf_url', 'level', 'duration_minutes', 'duration_seconds', 'difficulty', 'is_free', 'is_published', 'views_count', 'youtube_metadata', 'video_validation_status', 'matched_query', 'video_language_detected'])]
class Course extends Model
{
    use HasFactory;

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    public function studentDocuments(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(CourseProgress::class);
    }

    public function topicMastery(): HasMany
    {
        return $this->hasMany(TopicMastery::class);
    }

    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
            'is_published' => 'boolean',
            'duration_minutes' => 'integer',
            'duration_seconds' => 'integer',
            'views_count' => 'integer',
            'youtube_metadata' => 'array',
        ];
    }
}
