<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class YouTubeThumbnailService
{
    public function videoIdFromUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{6,})/', $url, $matches);

        return $matches[1] ?? null;
    }

    public function thumbnailForVideoId(?string $videoId): ?string
    {
        if (! $videoId) {
            return null;
        }

        $metadata = $this->metadataForVideoId($videoId);

        if (! $metadata) {
            return null;
        }

        return $metadata['thumbnail_url'] ?? "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg";
    }

    public function normalize(?string $thumbnail, ?string $videoId = null, ?string $youtubeUrl = null): ?string
    {
        $videoId = $videoId ?: $this->videoIdFromUrl($youtubeUrl);

        if ($videoId && $this->isUsableVideoId($videoId)) {
            return $this->thumbnailForVideoId($videoId);
        }

        if (! $thumbnail) {
            return null;
        }

        if (str_contains($thumbnail, 'i.ytimg.com/vi/')) {
            $id = $this->videoIdFromUrl(str_replace('/vi/', '/embed/', $thumbnail));

            return $id && $this->isUsableVideoId($id)
                ? $this->thumbnailForVideoId($id)
                : null;
        }

        return $thumbnail;
    }

    public function isUsableVideoId(?string $videoId): bool
    {
        if (! $videoId || in_array($videoId, ['dQw4w9WgXcQ', 'pH7QvZqZqZQ', 'Xf7Pj0vZqZQ', 'wT0ZqZpYqZQ'], true)) {
            return false;
        }

        return $this->metadataForVideoId($videoId) !== null;
    }

    public function metadataForVideoId(?string $videoId): ?array
    {
        if (! $videoId || in_array($videoId, ['dQw4w9WgXcQ', 'pH7QvZqZqZQ', 'Xf7Pj0vZqZQ', 'wT0ZqZpYqZQ'], true)) {
            return null;
        }

        return Cache::remember("youtube:oembed-metadata:{$videoId}", now()->addDays(7), function () use ($videoId) {
            try {
                $response = Http::timeout(8)->get('https://www.youtube.com/oembed', [
                    'url' => "https://www.youtube.com/watch?v={$videoId}",
                    'format' => 'json',
                ]);

                if ($response->failed()) {
                    return null;
                }

                return $response->json();
            } catch (\Throwable) {
                return null;
            }
        });
    }
}
