<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;
use Throwable;

class YouTubeVideoRanker
{
    public function rankPlannerVideo(string $lessonTitle, string $subject, string $learnerLevel = 'intermediate', string $language = 'ar', int $studentYear = 2, string $track = 'sciences_physiques'): ?array
    {
        $cacheKey = 'youtube_ranker:' . sha1(implode('|', [$subject, $lessonTitle, $track, $language, $studentYear, $learnerLevel]));

        return Cache::remember($cacheKey, now()->addDay(), fn () => $this->runRanker($lessonTitle, $subject, $learnerLevel, $language, $studentYear, $track));
    }

    private function runRanker(string $lessonTitle, string $subject, string $learnerLevel, string $language, int $studentYear, string $track): ?array
    {
        $apiKey = (string) config('services.youtube.key', '');

        if ($apiKey === '') {
            return null;
        }

        $script = base_path('scripts/youtube_video_ranker.py');

        if (! is_file($script)) {
            return null;
        }

        $payload = json_encode([
            'api_key' => $apiKey,
            'base_url' => config('services.youtube.base_url', 'https://www.googleapis.com/youtube/v3'),
            'lesson_title' => $lessonTitle,
            'subject' => $subject,
            'learner_level' => $learnerLevel,
            'language' => $language,
            'student_year' => $studentYear,
            'track' => $track,
            'include_comments' => false,
        ], JSON_UNESCAPED_UNICODE);

        try {
            $process = new Process([$this->pythonBinary(), $script]);
            $process->setInput($payload);
            $process->setTimeout(20);
            $process->run();

            if (! $process->isSuccessful()) {
                Log::warning('YouTube Python ranker failed.', [
                    'error' => $process->getErrorOutput(),
                    'output' => $process->getOutput(),
                ]);

                return null;
            }

            $result = json_decode($process->getOutput(), true);

            if (! is_array($result) || ! ($result['ok'] ?? false) || empty($result['video'])) {
                Log::info('YouTube Python ranker returned no approved video.', [
                    'lesson' => $lessonTitle,
                    'subject' => $subject,
                    'reason' => $result['reason'] ?? null,
                    'best' => $result['best'] ?? null,
                ]);

                return null;
            }

            $video = $result['video'];

            return [
                'id' => $video['id'] ?? null,
                'title' => $video['title'] ?? null,
                'description' => $video['description'] ?? '',
                'channel' => $video['channel'] ?? null,
                'thumbnail' => $video['thumbnail'] ?? null,
                'published_at' => $video['published_at'] ?? now()->toISOString(),
                'duration_minutes' => (int) ($video['duration_minutes'] ?? 0),
                'duration_min' => (int) ($video['duration_minutes'] ?? 0),
                'view_count' => (int) ($video['view_count'] ?? 0),
                'like_count' => (int) ($video['like_count'] ?? 0),
                'comment_count' => (int) ($video['comment_count'] ?? 0),
                'youtube_url' => $video['youtube_url'] ?? null,
                'embed_url' => $video['embed_url'] ?? null,
                'top_comments' => $video['top_comments'] ?? [],
                'top_videos' => $result['top_videos'] ?? [],
                'source' => 'python_youtube_ranker',
                'relevance_score' => (float) ($video['score'] ?? 0),
                'learner_level' => $learnerLevel,
                'language' => $language,
                'ranker_candidates' => $result['candidates'] ?? [],
                'fetched_at' => now()->toISOString(),
            ];
        } catch (Throwable $exception) {
            Log::warning('YouTube Python ranker crashed.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function pythonBinary(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
    }
}
