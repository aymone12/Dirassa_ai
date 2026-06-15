<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CuratedYouTubeCatalog
{
    public function __construct(private readonly YouTubeThumbnailService $thumbnailService)
    {
    }

    public function resolve(string $courseTitle, string $subjectSlug, string $language = 'fr'): ?array
    {
        $language = $this->normalizeLanguage($language);
        $normalizedTitle = $this->normalizeText($courseTitle);
        $subjectSlug = mb_strtolower($subjectSlug);

        foreach (config('curated_youtube.lessons', []) as $lesson) {
            if (($lesson['subject'] ?? '') !== $subjectSlug) {
                continue;
            }

            $tokens = $lesson['match'] ?? [];
            $matched = collect($tokens)->every(fn (string $token) => str_contains($normalizedTitle, $this->normalizeText($token)));

            if (! $matched) {
                continue;
            }

            $entry = $lesson[$language] ?? $lesson['fr'] ?? null;

            if (! $entry || empty($entry['id'])) {
                return null;
            }

            return $this->buildVideoPayload($entry, $language, 'curated_catalog');
        }

        return null;
    }

    public function alternatives(string $courseTitle, string $subjectSlug, string $language = 'fr', int $limit = 3): array
    {
        $language = $this->normalizeLanguage($language);
        $normalizedTitle = $this->normalizeText($courseTitle);

        return collect(config('curated_youtube.lessons', []))
            ->filter(function (array $lesson) use ($subjectSlug, $normalizedTitle) {
                if (($lesson['subject'] ?? '') !== mb_strtolower($subjectSlug)) {
                    return false;
                }

                return collect($lesson['match'] ?? [])
                    ->contains(fn (string $token) => str_contains($normalizedTitle, $this->normalizeText($token)));
            })
            ->take($limit)
            ->map(function (array $lesson) use ($language) {
                $entry = $lesson[$language] ?? $lesson['fr'] ?? null;

                if (! $entry) {
                    return null;
                }

                return $this->buildVideoPayload($entry, $language, 'curated_catalog');
            })
            ->filter()
            ->values()
            ->all();
    }

    public function isPlaceholderVideo(?string $youtubeLink, ?array $metadata = null): bool
    {
        $id = $this->extractVideoId($youtubeLink) ?? ($metadata['id'] ?? null);

        return ! $this->thumbnailService->isUsableVideoId($id);
    }

    public function buildFromVideoId(string $videoId, string $language = 'fr', ?string $channel = null, ?string $title = null): array
    {
        $payload = [
            'id' => $videoId,
            'title' => $title ?? "Cours YouTube {$videoId}",
            'channel' => $channel ?? 'YouTube',
            'thumbnail' => $this->thumbnailService->thumbnailForVideoId($videoId),
            'published_at' => now()->toISOString(),
            'duration_minutes' => 0,
            'view_count' => 0,
            'like_count' => 0,
            'comment_count' => 0,
            'youtube_url' => "https://www.youtube.com/watch?v={$videoId}",
            'embed_url' => "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1",
            'language' => $this->normalizeLanguage($language),
            'source' => 'curated_catalog',
            'fetched_at' => now()->toISOString(),
        ];

        $oembed = $this->fetchOembed($videoId);

        if ($oembed) {
            $payload['title'] = $oembed['title'] ?? $payload['title'];
            $payload['channel'] = $oembed['author_name'] ?? $payload['channel'];
            $payload['thumbnail'] = $this->thumbnailService->normalize($oembed['thumbnail_url'] ?? null, $videoId);
        }

        return $payload;
    }

    private function buildVideoPayload(array $entry, string $language, string $source): array
    {
        $video = $this->buildFromVideoId(
            $entry['id'],
            $language,
            $entry['channel'] ?? null,
            $entry['title'] ?? null,
        );

        $video['source'] = $source;
        $video['relevance_score'] = 100;

        return $video;
    }

    private function fetchOembed(string $videoId): ?array
    {
        try {
            $response = Http::timeout(8)->get('https://www.youtube.com/oembed', [
                'url' => "https://www.youtube.com/watch?v={$videoId}",
                'format' => 'json',
            ]);

            if ($response->failed()) {
                return null;
            }

            return $response->json();
        } catch (\Throwable $exception) {
            Log::info('YouTube oEmbed lookup failed.', [
                'video_id' => $videoId,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public function extractVideoId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:embed\/|v=|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function normalizeLanguage(string $language): string
    {
        return in_array($language, ['ar', 'fr', 'en'], true) ? $language : 'fr';
    }

    private function normalizeText(string $value): string
    {
        $value = mb_strtolower($value);
        $value = strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);

        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
