<?php

namespace App\Models;

use App\Services\YouTubeThumbnailService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'lesson_id',
    'lesson_title',
    'subject',
    'learner_level',
    'video_id',
    'title',
    'channel',
    'thumbnail',
    'youtube_url',
    'embed_url',
    'duration_min',
    'view_count',
    'like_count',
    'relevance_score',
    'has_trusted_video',
    'manual_override',
    'is_approved',
    'override_user_id',
    'fallback_reason',
    'metadata',
    'searched_at',
    'approved_at',
])]
class PlannerVideoRecommendation extends Model
{
    public function overrideUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'override_user_id');
    }

    public function toStudentPayload(): array
    {
        if (! $this->has_trusted_video) {
            return [
                'id' => null,
                'title' => null,
                'channel' => null,
                'thumbnail' => null,
                'youtube_url' => null,
                'embed_url' => null,
                'duration_min' => 0,
                'view_count' => 0,
                'like_count' => 0,
                'has_trusted_video' => false,
                'student_message' => 'La vidéo idéale n’est pas disponible pour le moment. Tu peux quand même avancer avec le résumé, le quiz et les exercices.',
            ];
        }

        return [
            'id' => $this->video_id,
            'title' => $this->title,
            'channel' => $this->channel,
            'thumbnail' => $this->safeThumbnail(),
            'youtube_url' => $this->youtube_url,
            'embed_url' => $this->embed_url,
            'duration_min' => $this->duration_min,
            'view_count' => $this->view_count,
            'like_count' => $this->like_count,
            'has_trusted_video' => true,
            'top_videos' => $this->metadata['top_videos'] ?? $this->metadata['ranker_candidates'] ?? [],
            'student_message' => 'Vidéo recommandée pour cette leçon.',
        ];
    }

    protected function casts(): array
    {
        return [
            'duration_min' => 'integer',
            'view_count' => 'integer',
            'like_count' => 'integer',
            'relevance_score' => 'float',
            'has_trusted_video' => 'boolean',
            'manual_override' => 'boolean',
            'is_approved' => 'boolean',
            'metadata' => 'array',
            'searched_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    private function safeThumbnail(): ?string
    {
        return app(YouTubeThumbnailService::class)->normalize($this->thumbnail, $this->video_id, $this->youtube_url);
    }
}
