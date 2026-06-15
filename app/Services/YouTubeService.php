<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YouTubeService
{
    private string $apiKey;
    private string $baseUrl;
    private int $maxResults;
    private int $maxDurationMinutes;
    private ?string $lastYoutubeError = null;

    public function __construct(
        private readonly CuratedYouTubeCatalog $catalog,
        private readonly YouTubeThumbnailService $thumbnailService,
        private readonly YouTubeVideoRanker $videoRanker,
        private readonly LearningContentPolicy $contentPolicy,
    ) {
        $this->apiKey              = config('services.youtube.key', '');
        $this->baseUrl             = rtrim((string) config('services.youtube.base_url', 'https://www.googleapis.com/youtube/v3'), '/');
        $this->maxResults          = (int) config('services.youtube.max_results', 10);
        $this->maxDurationMinutes  = (int) config('services.youtube.max_duration_minutes', 25);
    }

    public function findBestVideo(
        string $courseTitle,
        string $subject,
        string $track,
        string $language = 'fr',
        ?string $subjectSlug = null,
    ): ?array {
        $language = $this->catalog->normalizeLanguage($language);
        $subjectSlug = $subjectSlug ?? $this->subjectSlugFromName($subject);

        $curated = $this->catalog->resolve($courseTitle, $subjectSlug, $language);
        if ($curated) {
            $enriched = $this->enrichVideoFromApi($curated, $language, 'curated_catalog');

            if (! empty($enriched['thumbnail']) && $this->declaredLanguageMatches($enriched, $language)) {
                return $enriched;
            }
        }

        if (empty($this->apiKey)) {
            return null;
        }

        $query = $this->buildQuery($courseTitle, $subject, $track, $language);
        $candidates = $this->searchVideos($query, $this->maxResults, 'any', $language);

        if (empty($candidates)) {
            return null;
        }

        $videoIds = array_column($candidates, 'id');
        $details  = $this->getVideoDetails($videoIds, false, 60, $language);

        if (empty($details)) {
            return null;
        }

        $details = array_values(array_filter(
            $details,
            fn (array $video) => $this->declaredLanguageMatches($video, $language)
                && $this->videoIsTopicallyRelevant($video, $courseTitle, $subject, $language),
        ));

        if (empty($details)) {
            return null;
        }

        $scored = array_map(
            fn ($video) => array_merge($video, ['score' => $this->scoreVideo($video, $track, $language, $courseTitle, $subject)]),
            $details,
        );
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        $best = $scored[0] ?? null;

        if ($best === null || ($best['score'] ?? 0) < 40) {
            return null;
        }

        return array_merge($best, [
            'embed_url' => $this->youtubeEmbedUrl($best['id']),
            'language' => $language,
            'source' => 'youtube_api',
            'relevance_score' => $best['score'],
            'matched_query' => $query,
            'fetched_at' => now()->toISOString(),
        ]);
    }

    public function findCourseVideos(
        string $courseTitle,
        string $subject,
        string $track,
        string $language = 'fr',
        ?string $subjectSlug = null,
    ): array {
        $language = $this->catalog->normalizeLanguage($language);
        $subjectSlug = $subjectSlug ?? $this->subjectSlugFromName($subject);

        $primary = $this->findBestVideo($courseTitle, $subject, $track, $language, $subjectSlug);
        $alternatives = $this->catalog->alternatives($courseTitle, $subjectSlug, $language, 3);

        if ($primary) {
            $alternatives = collect($alternatives)
                ->reject(fn (array $video) => ($video['id'] ?? null) === ($primary['id'] ?? null))
                ->values()
                ->all();
        }

        return [
            'primary' => $primary,
            'alternatives' => $alternatives,
            'language' => $language,
            'api_available' => empty($this->lastYoutubeError),
            'api_error' => $this->lastYoutubeError,
        ];
    }

    public function findBestPlannerVideo(string $lessonTitle, string $subject, string $learnerLevel = 'intermediate', ?string $language = null, int $studentYear = 2, string $track = 'sciences_physiques'): ?array
    {
        $this->lastYoutubeError = null;
        $learnerLevel = $this->normalizeLearnerLevel($learnerLevel);
        $language = $language ?: $this->plannerLanguageForSubject($subject);

        $approved = $this->approvedPlannerVideo($lessonTitle, $subject, $language, $studentYear);
        if ($approved) {
            return array_merge($approved, [
                'source' => 'approved_planner_video',
                'relevance_score' => 100,
                'learner_level' => $learnerLevel,
            ]);
        }

        if (empty($this->apiKey)) {
            return $this->fallbackPlannerVideo($lessonTitle, $subject, 'Clé YouTube manquante.');
        }

        $rankedVideo = $this->videoRanker->rankPlannerVideo($lessonTitle, $subject, $learnerLevel, $language, $studentYear, $track);

        if ($rankedVideo
            && ! empty($rankedVideo['embed_url'])
            && ! empty($rankedVideo['id'])
            && $this->contentPolicy->videoMatchesLesson($rankedVideo, $lessonTitle, $subject, null, $studentYear)
        ) {
            return $rankedVideo;
        }

        return $this->fallbackPlannerVideo($lessonTitle, $subject, 'Aucune vidéo arabe fiable trouvée par le ranker YouTube Data API v3.');
    }

    private function approvedPlannerVideo(string $lessonTitle, string $subject, string $language, int $studentYear): ?array
    {
        $videoId = match ($subject) {
            'Langue Arabe' => 'c0N2DTBSNVM',
            'Éducation Islamique' => 'EbPavI4WJHs',
            'Français' => '2G7sehnMvvs',
            'Histoire-Géographie', 'Histoire-Géo' => '6g-BVFH8kGA',
            'Physique-Chimie' => 'YCzE0EZvsC8',
            'Mathématiques' => 'JNtJM-0jAQs',
            'SVT' => 'YyyOP9paZXU',
            'Philosophie' => 'WqpzKzS5rb0',
            default => null,
        };

        if (! $videoId) {
            return null;
        }

        $video = $this->catalog->buildFromVideoId($videoId, $language, 'Approved BAC video');

        return $this->contentPolicy->videoMatchesLesson($video, $lessonTitle, $subject, null, $studentYear)
            ? $video
            : null;
    }

    // ─── private helpers ─────────────────────────────────────────────────────

    private function buildQuery(string $title, string $subject, string $track, string $language = 'fr'): string
    {
        $trackKeywords = [
            'BAC_PC' => 'bac physique chimie maroc 2eme bac',
            'BAC_SVT' => 'bac svt sciences vie terre maroc 2eme bac',
            'BAC_SM' => 'bac sciences mathématiques maroc 2eme bac',
            'BAC_SE' => 'bac sciences expérimentales maroc 2eme bac',
            'sciences_physiques' => 'sciences physiques 2 bac maroc',
            'svt' => 'sciences de la vie et de la terre 2 bac maroc',
            'sciences_math' => 'sciences mathématiques 2 bac maroc',
            'sciences_economiques' => 'sciences économiques bac maroc',
            'lettres' => 'lettres sciences humaines bac maroc',
            'regional' => 'الأولى باك الامتحان الجهوي المغرب',
        ];

        $keyword = $trackKeywords[$track] ?? 'bac maroc 2eme bac';
        $cleanTitle = preg_replace('/\b(les|des|du|de|la|le|et|en|un|une)\b/i', '', $title);
        $cleanTitle = trim(preg_replace('/\s+/', ' ', $cleanTitle));
        $languageHint = $language === 'ar' ? 'شرح عربي الدرس كامل باك المغرب' : 'cours explication français';

        return trim("{$cleanTitle} {$subject} {$keyword} {$languageHint}");
    }

    private function scoreVideo(array $video, string $track = 'BAC_PC', string $language = 'fr', string $lessonTitle = '', string $subject = ''): int
    {
        $score   = 0;
        $minutes = $video['duration_minutes'];

        // Duration scoring
        if ($minutes >= 8 && $minutes <= 20) {
            $score += 40;
        } elseif ($minutes > 20 && $minutes <= $this->maxDurationMinutes) {
            $score += 20;
        } elseif ($minutes < 8) {
            $score += 10;
        } else {
            $score -= 20;
        }

        // View count scoring
        $views = $video['view_count'];
        if ($views > 50000) {
            $score += 30;
        } elseif ($views > 10000) {
            $score += 20;
        } elseif ($views > 5000) {
            $score += 10;
        }

        // Recency scoring
        $year = (int) substr($video['published_at'], 0, 4);
        if ($year >= 2023) {
            $score += 20;
        } elseif ($year >= 2021) {
            $score += 10;
        }

        // Subject-specific keyword scoring
        $titleLower = mb_strtolower($video['title']);

        $sharedKeywords = ['maroc', 'bac', 'درس', 'شرح', 'دروس', 'تعليم'];
        $trackKeywords  = [
            'BAC_PC'  => ['physique', 'chimie', 'pc', 'فيزياء', 'كيمياء'],
            'BAC_SVT' => ['svt', 'biologie', 'géologie', 'sciences de la vie', 'علوم الحياة', 'جيولوجيا'],
            'BAC_SM'  => ['mathématiques', 'math', 'رياضيات'],
            'BAC_SE'  => ['sciences expérimentales'],
        ];

        $keywords = array_merge($sharedKeywords, $trackKeywords[$track] ?? []);

        foreach ($keywords as $kw) {
            if (str_contains($titleLower, mb_strtolower($kw))) {
                $score += 5;
                break;
            }
        }

        $haystack = $this->normalizeText(($video['title'] ?? '') . ' ' . ($video['description'] ?? '') . ' ' . ($video['channel'] ?? ''));

        if ($language === 'ar') {
            if ($this->videoLanguageScore($video, $language) >= 30) {
                $score += 40;
            } elseif ($this->containsArabic($video['title'] ?? '')) {
                $score += 35;
            }
        } else {
            if ($this->videoLanguageScore($video, $language) >= 30) {
                $score += 40;
            } elseif (! $this->containsArabic($video['title'] ?? '')) {
                $score += 25;
            }
        }

        $score += $this->videoLanguageScore($video, $language);

        if ($this->containsAny($haystack, config('curated_youtube.trusted_channels.' . $language, []))) {
            $score += 20;
        }

        if ($lessonTitle !== '') {
            $coverage = $this->lessonTokenCoverage($lessonTitle, $haystack);
            $score += (int) round($coverage * 40);
        }

        if ($subject !== '') {
            $profile = $this->subjectProfile($subject);
            if ($this->containsAny($haystack, $profile['positive'])) {
                $score += 15;
            }
            if ($this->containsAny($haystack, $profile['negative'])) {
                $score -= 40;
            }
        }

        return $score;
    }

    private function declaredLanguageMatches(array $video, string $language): bool
    {
        $declared = array_values(array_filter([
            $video['default_audio_language'] ?? null,
            $video['default_language'] ?? null,
        ]));

        if (empty($declared)) {
            return true;
        }

        return collect($declared)->contains(fn (string $value) => str_starts_with(mb_strtolower($value), $language));
    }

    private function videoIsTopicallyRelevant(array $video, string $lessonTitle, string $subject, string $language): bool
    {
        $haystack = $this->normalizeText(($video['title'] ?? '') . ' ' . ($video['description'] ?? '') . ' ' . ($video['channel'] ?? ''));
        $profile = $this->subjectProfile($subject);

        if ($haystack === '' || $this->containsAny($haystack, $profile['negative'])) {
            return false;
        }

        if (! $this->containsAny($haystack, $profile['positive'])) {
            return false;
        }

        if ($language === 'ar' && ! $this->containsArabic(($video['title'] ?? '') . ' ' . ($video['description'] ?? ''))) {
            return false;
        }

        return $this->matchedLessonTokenCount($lessonTitle, $haystack) >= 2
            || $this->lessonTokenCoverage($lessonTitle, $haystack) >= 0.45;
    }

    private function videoLanguageScore(array $video, string $language): int
    {
        $declared = array_values(array_filter([
            $video['default_audio_language'] ?? null,
            $video['default_language'] ?? null,
        ]));

        foreach ($declared as $value) {
            if (str_starts_with(mb_strtolower($value), $language)) {
                return 35;
            }
        }

        $haystack = ($video['title'] ?? '') . ' ' . ($video['description'] ?? '') . ' ' . ($video['channel'] ?? '');

        if ($language === 'ar') {
            return $this->containsArabic($haystack) ? 20 : -25;
        }

        return $this->containsArabic($haystack) ? -20 : 10;
    }

    private function searchVideos(string $query, int $maxResults, string $videoDuration = 'medium', string $language = 'fr'): array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/search', [
            'part'              => 'id',
            'q'                 => $query,
            'type'              => 'video',
            'videoDuration'     => $videoDuration,
            'relevanceLanguage' => $language,
            'regionCode'        => 'MA',
            'maxResults'        => $maxResults,
            'key'               => $this->apiKey,
        ]);

        if ($response->failed()) {
            $this->lastYoutubeError = $this->youtubeErrorMessage($response->json() ?: []);

            Log::warning('YouTube search failed for planner.', [
                'status' => $response->status(),
                'body' => $response->json() ?: $response->body(),
            ]);

            return [];
        }

        return array_map(
            fn ($item) => ['id' => $item['id']['videoId']],
            $response->json('items') ?? []
        );
    }

    private function getVideoDetails(array $videoIds, bool $enforceMaxDuration = true, int $maxMinutes = 0, ?string $language = null): array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/videos', [
            'part' => 'snippet,contentDetails,statistics,localizations',
            'id'   => implode(',', $videoIds),
            'key'  => $this->apiKey,
        ]);

        if ($response->failed()) {
            $this->lastYoutubeError = $this->youtubeErrorMessage($response->json() ?: []);

            Log::warning('YouTube details failed for planner.', [
                'status' => $response->status(),
                'body' => $response->json() ?: $response->body(),
            ]);

            return [];
        }

        $items = $response->json('items') ?? [];
        $durationLimit = $maxMinutes > 0 ? $maxMinutes : $this->maxDurationMinutes;

        return array_values(array_filter(array_map(function (array $item) use ($enforceMaxDuration, $durationLimit) {
            $minutes = $this->parseDuration($item['contentDetails']['duration'] ?? 'PT0S');

            if ($enforceMaxDuration && $minutes > $durationLimit) {
                return null;
            }

            $thumbnail = $this->safeYouTubeThumbnail($item['id'], $item['snippet']['thumbnails'] ?? []);

            return [
                'id'               => $item['id'],
                'title'            => $item['snippet']['title'],
                'description'      => $item['snippet']['description'] ?? '',
                'channel'          => $item['snippet']['channelTitle'],
                'default_language' => $item['snippet']['defaultLanguage'] ?? null,
                'default_audio_language' => $item['snippet']['defaultAudioLanguage'] ?? null,
                'available_localizations' => array_keys($item['localizations'] ?? []),
                'thumbnail'        => $thumbnail['url'],
                'thumbnail_variants' => $thumbnail['variants'],
                'published_at'     => $item['snippet']['publishedAt'],
                'duration_minutes' => $minutes,
                'view_count'       => (int) ($item['statistics']['viewCount'] ?? 0),
                'like_count'       => (int) ($item['statistics']['likeCount'] ?? 0),
                'comment_count'    => (int) ($item['statistics']['commentCount'] ?? 0),
                'youtube_url'      => 'https://www.youtube.com/watch?v=' . $item['id'],
            ];
        }, $items)));
    }

    private function buildPlannerQueries(string $lessonTitle, string $subject, string $learnerLevel = 'intermediate'): array
    {
        $profile = $this->subjectProfile($subject);
        $subjectTerms = implode(' ', array_slice($profile['positive'], 0, 4));
        $levelHint = match ($learnerLevel) {
            'beginner' => 'شرح مبسط للمبتدئين أساسيات',
            'advanced' => 'تمارين وطنية منهجية باك',
            default => 'شرح واضح مع أمثلة',
        };

        return array_values(array_unique(array_filter([
            "{$subject} BAC Maroc {$lessonTitle} {$levelHint}",
            "{$lessonTitle} {$subjectTerms} باك المغرب {$levelHint}",
            "{$lessonTitle} {$subject} 2 bac maroc {$levelHint}",
            "{$lessonTitle} cours {$subject} bac maroc {$levelHint}",
        ])));
    }

    private function safeYouTubeThumbnail(string $videoId, array $thumbnails = []): array
    {
        $variants = [
            'default' => $thumbnails['default']['url'] ?? "https://i.ytimg.com/vi/{$videoId}/default.jpg",
            'medium' => $thumbnails['medium']['url'] ?? "https://i.ytimg.com/vi/{$videoId}/mqdefault.jpg",
            'high' => $thumbnails['high']['url'] ?? "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
        ];

        // Store a validated mqdefault URL so invalid IDs do not create gray placeholders.
        return [
            'url' => $this->thumbnailService->normalize($variants['medium'], $videoId),
            'variants' => $variants,
        ];
    }

    private function scorePlannerVideo(array $video, string $lessonTitle, string $subject, string $learnerLevel = 'intermediate', string $language = 'ar'): float
    {
        $title = $this->normalizeText($video['title'] ?? '');
        $description = $this->normalizeText($video['description'] ?? '');
        $channel = $this->normalizeText($video['channel'] ?? '');
        $haystack = "{$title} {$description} {$channel}";
        $profile = $this->subjectProfile($subject);
        $score = 0;

        if ($this->containsArabic($video['title'] ?? '')) {
            $score += 50;
        }

        $score += $this->videoLanguageScore($video, $language);

        if ($this->containsAny($haystack, ['bac maroc', 'bac ma', '2 bac', '2eme bac', '2ème bac', 'baccalaureat maroc', 'باك', 'الباك', 'المغرب'])) {
            $score += 40;
        }

        if ($this->containsAny($haystack, $profile['positive'])) {
            $score += 30;
        }

        $lessonCoverage = $this->lessonTokenCoverage($lessonTitle, $haystack);
        $score += $lessonCoverage * 80;

        if ($this->containsAny($haystack, ['maroc', 'morocco', 'المغرب', 'مغربي', 'تمارين وطنية', 'examen national', 'national'])) {
            $score += 20;
        }

        $year = (int) substr($video['published_at'] ?? '', 0, 4);
        if ($year >= now()->year - 2) {
            $score += 15;
        } elseif ($year >= now()->year - 5) {
            $score += 8;
        }

        $minutes = (int) $video['duration_minutes'];
        if ($minutes >= 8 && $minutes <= 45) {
            $score += 10;
        } elseif ($minutes > 60) {
            $score -= 20;
        }

        $score += $this->learnerLevelDurationScore($minutes, $learnerLevel);

        if ($learnerLevel === 'beginner' && $this->containsAny($haystack, ['simple', 'facile', 'مبسط', 'للمبتدئين', 'أساسيات'])) {
            $score += 20;
        }

        if ($learnerLevel === 'advanced' && $this->containsAny($haystack, ['examen national', 'national', 'تمارين وطنية', 'منهجية', 'bac'])) {
            $score += 20;
        }

        if ($this->containsAny($haystack, $profile['negative'])) {
            $score -= 100;
        }

        if (! $this->containsAny($haystack, $profile['positive']) || $lessonCoverage < 0.35) {
            $score -= 80;
        }

        return round($score, 2);
    }

    private function plannerLanguageForSubject(string $subject): string
    {
        return match ($subject) {
            'Français' => 'fr',
            default => 'ar',
        };
    }

    private function normalizeLearnerLevel(string $learnerLevel): string
    {
        return in_array($learnerLevel, ['beginner', 'intermediate', 'advanced'], true)
            ? $learnerLevel
            : 'intermediate';
    }

    private function learnerLevelDurationScore(int $minutes, string $learnerLevel): int
    {
        return match ($this->normalizeLearnerLevel($learnerLevel)) {
            'beginner' => $minutes >= 6 && $minutes <= 18 ? 20 : ($minutes > 35 ? -25 : 0),
            'advanced' => $minutes >= 18 && $minutes <= 50 ? 20 : ($minutes < 8 ? -15 : 0),
            default => $minutes >= 10 && $minutes <= 35 ? 15 : 0,
        };
    }

    private function youtubeEmbedUrl(string $videoId): string
    {
        return "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1";
    }

    private function subjectProfile(string $subject): array
    {
        $profiles = [
            'SVT' => [
                'positive' => ['svt', 'sciences de la vie', 'sciences de la terre', 'biologie', 'geologie', 'علوم الحياة', 'علوم الارض', 'العلوم الطبيعية', 'استهلاك المادة', 'atp'],
                'negative' => ['math', 'mathematique', 'رياضيات', 'logique', 'منطق', 'physique', 'chimie', 'فيزياء', 'كيمياء', 'philosophie', 'فلسفة'],
            ],
            'Physique-Chimie' => [
                'positive' => ['physique', 'chimie', 'pc', 'فيزياء', 'كيمياء', 'علوم فيزيائية'],
                'negative' => ['svt', 'biologie', 'علوم الحياة', 'math', 'رياضيات', 'philosophie', 'فلسفة'],
            ],
            'Mathématiques' => [
                'positive' => ['math', 'mathematique', 'رياضيات', 'fonction', 'limite', 'derivation', 'integrale'],
                'negative' => ['svt', 'biologie', 'علوم الحياة', 'physique', 'chimie', 'فيزياء', 'كيمياء', 'philosophie', 'فلسفة'],
            ],
            'Langue Arabe' => [
                'positive' => ['arabe', 'العربية', 'اللغة العربية', 'النصوص', 'النحو', 'الصرف'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Arabe' => [
                'positive' => ['arabe', 'العربية', 'اللغة العربية', 'النصوص', 'النحو', 'الصرف'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Éducation Islamique' => [
                'positive' => ['islamique', 'الإسلامية', 'التربية الإسلامية', 'اسلامية', 'مدخل', 'سورة'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Histoire-Géographie' => [
                'positive' => ['histoire', 'geographie', 'géographie', 'تاريخ', 'التاريخ', 'جغرافيا', 'الجغرافيا'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Français' => [
                'positive' => ['francais', 'français', 'langue francaise', 'dissertation', 'commentaire compose'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Anglais' => [
                'positive' => ['anglais', 'english', 'الانجليزية', 'الإنجليزية', 'grammar', 'writing'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
            'Philosophie' => [
                'positive' => ['philosophie', 'فلسفة', 'conscience', 'liberte', 'verite'],
                'negative' => ['svt', 'math', 'physique', 'chimie', 'رياضيات', 'فيزياء', 'كيمياء'],
            ],
        ];

        return $profiles[$subject] ?? [
            'positive' => [$this->normalizeText($subject)],
            'negative' => [],
        ];
    }

    private function matchedLessonTokenCount(string $lessonTitle, string $haystack): int
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $this->normalizeText($lessonTitle), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_unique(array_filter(
            $tokens,
            fn (string $token) => mb_strlen($token) >= 3 && ! in_array($token, $this->plannerStopWords(), true),
        )));

        return collect($tokens)
            ->filter(fn (string $token) => str_contains($haystack, $token))
            ->count();
    }

    private function lessonTokenCoverage(string $lessonTitle, string $haystack): float
    {
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $this->normalizeText($lessonTitle), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_filter($tokens, fn (string $token) => mb_strlen($token) >= 3 && ! in_array($token, $this->plannerStopWords(), true)));

        if (empty($tokens)) {
            return 0.0;
        }

        $matches = 0;

        foreach ($tokens as $token) {
            if (str_contains($haystack, $token)) {
                $matches++;
            }
        }

        return $matches / count($tokens);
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

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            $needle = $this->normalizeText($needle);

            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function containsArabic(string $value): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $value);
    }

    private function plannerStopWords(): array
    {
        return ['les', 'des', 'une', 'avec', 'dans', 'pour', 'cours', 'شرح', 'درس', 'باك', 'المغرب'];
    }

    private function fetchTopComments(string $videoId): array
    {
        $response = Http::timeout(8)->get($this->baseUrl . '/commentThreads', [
            'part'       => 'snippet',
            'videoId'    => $videoId,
            'order'      => 'relevance',
            'maxResults' => 3,
            'key'        => $this->apiKey,
        ]);

        if ($response->failed()) {
            Log::info('YouTube comments unavailable for planner.', [
                'video_id' => $videoId,
                'status' => $response->status(),
            ]);

            return [];
        }

        return collect($response->json('items', []))
            ->map(fn (array $comment) => [
                'author' => $comment['snippet']['topLevelComment']['snippet']['authorDisplayName'] ?? '',
                'text' => mb_substr($comment['snippet']['topLevelComment']['snippet']['textOriginal'] ?? '', 0, 200),
                'likes' => (int) ($comment['snippet']['topLevelComment']['snippet']['likeCount'] ?? 0),
            ])
            ->all();
    }

    private function parseDuration(string $iso8601): int
    {
        preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/', $iso8601, $m);

        return ((int) ($m[1] ?? 0)) * 60 + (int) ($m[2] ?? 0);
    }

    private function fallbackPlannerVideo(string $lessonTitle, string $subject, string $reason): array
    {
        Log::warning('Using planner fallback YouTube video.', [
            'lesson' => $lessonTitle,
            'subject' => $subject,
            'reason' => $reason,
        ]);

        return [
            'id' => null,
            'title' => "Aucune vidéo fiable trouvée - {$lessonTitle}",
            'channel' => 'Dirassa AI',
            'thumbnail' => '',
            'published_at' => now()->toISOString(),
            'duration_minutes' => 0,
            'duration_min' => 0,
            'view_count' => 0,
            'like_count' => 0,
            'comment_count' => 0,
            'youtube_url' => null,
            'embed_url' => null,
            'is_capped' => false,
            'top_comments' => [],
            'source' => 'fallback',
            'fallback_reason' => $reason,
            'requires_manual_search' => true,
            'fetched_at' => now()->toISOString(),
        ];
    }

    private function enrichVideoFromApi(array $video, string $language, string $source): array
    {
        if (empty($this->apiKey) || empty($video['id'])) {
            return array_merge($video, ['language' => $language, 'source' => $source]);
        }

        $details = $this->getVideoDetails([$video['id']], false, 90, $language);

        if (empty($details[0])) {
            return array_merge($video, ['language' => $language, 'source' => $source]);
        }

        return array_merge($video, $details[0], [
            'embed_url' => $this->youtubeEmbedUrl($video['id']),
            'language' => $language,
            'source' => $source,
            'relevance_score' => $video['relevance_score'] ?? 100,
            'fetched_at' => now()->toISOString(),
        ]);
    }

    private function subjectSlugFromName(string $subject): string
    {
        $map = [
            'physique-chimie' => 'pc',
            'physique chimie' => 'pc',
            'pc' => 'pc',
            'svt' => 'svt',
            'sciences de la vie et de la terre' => 'svt',
            'mathématiques' => 'math',
            'mathematiques' => 'math',
            'math' => 'math',
        ];

        $normalized = $this->normalizeText($subject);

        return $map[$normalized] ?? strtok($normalized, ' ') ?: 'general';
    }

    private function youtubeErrorMessage(array $payload): string
    {
        $reason = data_get($payload, 'error.details.0.reason') ?? data_get($payload, 'error.errors.0.reason');
        $message = data_get($payload, 'error.message', 'Erreur YouTube API.');

        return match ($reason) {
            'API_KEY_IP_ADDRESS_BLOCKED' => "Clé YouTube bloquée par restriction IP. Ajoutez l'IP du serveur dans Google Cloud API restrictions.",
            'API_KEY_HTTP_REFERRER_BLOCKED' => "Clé YouTube bloquée par restriction de référent HTTP. Autorisez le domaine local ou utilisez une clé serveur.",
            'SERVICE_DISABLED' => 'YouTube Data API v3 est désactivée sur ce projet Google Cloud.',
            'QUOTA_EXCEEDED', 'quotaExceeded' => 'Quota YouTube Data API dépassé.',
            default => $message,
        };
    }
}
