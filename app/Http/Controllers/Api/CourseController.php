<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Services\ReadinessService;
use App\Services\StudentActivityService;
use App\Services\StudentPointsService;
use App\Services\CuratedYouTubeCatalog;
use App\Services\YouTubeService;
use App\Services\YouTubeThumbnailService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CourseController extends Controller
{
    use ApiResponse;

    public function index(Request $request, CuratedYouTubeCatalog $catalog, YouTubeService $youtube): JsonResponse
    {
        $student = auth()->user()->student;
        $language = $this->resolveVideoLanguage($request);

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $query = Course::with('subject')
            ->withCount('exercises')
            ->where('is_published', true)
            ->whereHas('subject', fn ($q) => $q->whereIn('slug', $this->allowedSubjectSlugs($student)))
            ->where(function ($q) use ($student) {
                $q->where('level', $student->level)
                  ->orWhere('level', 'ALL');
            });

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->input('difficulty'));
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->input('search') . '%');
        }

        $courses = $query->orderBy('created_at', 'desc')
                         ->orderBy('id', 'asc')
                         ->paginate(12);

        $courses->getCollection()->transform(function (Course $course) use ($catalog, $youtube, $language, $student) {
            try {
                $this->ensureCourseLanguageVideo($course, $catalog, $youtube, $language, $student?->level ?? 'BAC_PC');
                $video = $this->courseVideoPayload($course);
            } catch (\Throwable $exception) {
                Log::warning('Course video verification skipped on listing.', [
                    'course_id' => $course->id,
                    'message' => $exception->getMessage(),
                ]);

                $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
                $video = [
                    'thumbnail_url' => null,
                    'youtube_link' => null,
                    'embed_url' => null,
                    'youtube_metadata' => array_merge($metadata, [
                        'validation_status' => 'unverified',
                        'rejected_reason' => 'video_verification_failed',
                    ]),
                    'video_available' => false,
                    'video_validation_status' => 'unverified',
                    'video_title' => null,
                    'video_message' => 'Aucune vidéo vérifiée pour ce cours. Utilise le résumé et les exercices en attendant.',
                ];
            }

            $course->thumbnail_url = $video['thumbnail_url'];
            $course->youtube_link = $video['youtube_link'];
            $course->youtube_metadata = $video['youtube_metadata'];
            $course->embed_url = $video['embed_url'];
            $course->video_available = $video['video_available'];
            $course->video_title = $video['video_title'];
            $course->video_message = $video['video_message'];

            return $course;
        });

        return $this->paginated($courses);
    }

    public function show(Course $course, YouTubeService $youtube, CuratedYouTubeCatalog $catalog, Request $request): JsonResponse
    {
        $language = $this->resolveVideoLanguage($request);
        $student = auth()->user()->student;
        abort_unless(! $student || in_array($course->subject?->slug, $this->allowedSubjectSlugs($student), true), 403);
        $track = $student?->level ?? 'BAC_PC';
        $storedLanguage = $course->youtube_metadata['language'] ?? null;
        $isPlaceholder = $catalog->isPlaceholderVideo($course->youtube_link, $course->youtube_metadata);

        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
        $metadataIncomplete = empty($metadata['duration_minutes']) || empty($metadata['view_count']);

        $needsRefresh = $isPlaceholder
            || is_null($course->youtube_link)
            || $storedLanguage !== $language
            || $metadataIncomplete
            || $course->updated_at->diffInDays(now()) > 30;

        $videoBundle = ['primary' => null, 'alternatives' => [], 'language' => $language];

        if ($needsRefresh && $course->subject) {
            $approved = $this->approvedVideoForCourse($course, $catalog, $language)
                ?? $catalog->resolve($course->title, $course->subject->slug, $language);
            $videoBundle = [
                'primary' => $approved,
                'alternatives' => $approved ? [] : [],
                'language' => $language,
            ];

            if (! $approved) {
                $videoBundle = $youtube->findCourseVideos(
                    $course->title,
                    $course->subject->name,
                    $track,
                    $language,
                    $course->subject->slug,
                );
            }

            if ($videoBundle['primary']) {
                $video = $videoBundle['primary'];
                $course->update([
                    'youtube_link' => $video['youtube_url'],
                    'thumbnail_url' => $video['thumbnail'],
                    'duration_minutes' => $video['duration_minutes'] ?: $course->duration_minutes,
                    'youtube_metadata' => array_merge($video, [
                        'validation_status' => $this->videoValidationStatusFor($video),
                    ]),
                ] + $this->videoValidationColumnsFor($video, $language));
            }
        } elseif ($course->youtube_metadata) {
            $videoBundle['primary'] = $course->youtube_metadata;
            $videoBundle['alternatives'] = $catalog->alternatives(
                $course->title,
                $course->subject?->slug ?? 'general',
                $language,
                3,
            );
        }

        $course->load([
            'subject',
            'exercises' => fn ($q) => $q->orderBy('difficulty')->orderBy('sort_order'),
        ]);

        $payload = $course->toArray();
        $payload = array_merge($payload, $this->courseVideoPayload($course));
        $payload['video_language'] = $language;
        $payload['video_bundle'] = $videoBundle;

        return $this->success($payload);
    }

    private function resolveVideoLanguage(Request $request): string
    {
        $student = $request->user()?->student;

        if ($student && method_exists($student, 'contentLanguage')) {
            return $student->contentLanguage();
        }

        return ($student?->is_biof ?? false) ? 'fr' : 'ar';
    }

    private function allowedSubjectSlugs($student): array
    {
        if ((int) ($student?->bac_year ?? 2) === 1) {
            return collect(config('bac_subjects.tracks.regional.subjects', []))
                ->map(fn (array $subject) => config('learning_sessions.subjects.' . ($subject['en'] ?? '') . '.slug'))
                ->filter()
                ->values()
                ->all();
        }

        $track = $student?->track ?: 'sciences_physiques';
        $subjects = collect($student?->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []));

        return $subjects
            ->map(fn (array $subject) => config('learning_sessions.subjects.' . ($subject['en'] ?? '') . '.slug'))
            ->filter()
            ->values()
            ->all();
    }

    private function courseVideoPayload(Course $course): array
    {
        $thumbnailService = app(YouTubeThumbnailService::class);
        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
        $videoId = $metadata['id'] ?? $thumbnailService->videoIdFromUrl($course->youtube_link);
        $matchesCourse = $this->videoMatchesCourse($course, $metadata, $videoId);
        $thumbnail = $thumbnailService->normalize(
            $course->thumbnail_url,
            $videoId,
            $course->youtube_link,
        );
        $validationStatus = $this->courseVideoValidationStatus($course, $metadata);
        $isApproved = $validationStatus === 'approved';
        $videoAvailable = $isApproved && $videoId && $thumbnail && $matchesCourse;
        $metadata = array_merge($metadata, [
            'id' => $videoAvailable ? $videoId : null,
            'thumbnail' => $videoAvailable ? $thumbnail : null,
            'embed_url' => $videoAvailable ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1" : null,
            'validation_status' => $validationStatus,
            'matched_query' => $course->matched_query ?? ($metadata['matched_query'] ?? null),
            'language_detected' => $course->video_language_detected ?? ($metadata['language'] ?? null),
            'rejected_reason' => $videoAvailable ? null : 'video_not_approved_or_does_not_match_course',
        ]);

        return [
            'thumbnail_url' => $videoAvailable ? $thumbnail : null,
            'youtube_link' => $videoAvailable ? ($course->youtube_link ?: "https://www.youtube.com/watch?v={$videoId}") : null,
            'embed_url' => $metadata['embed_url'],
            'youtube_metadata' => $metadata,
            'video_available' => (bool) $videoAvailable,
            'video_validation_status' => $validationStatus,
            'video_title' => $videoAvailable ? ($metadata['title'] ?? null) : null,
            'video_message' => $videoAvailable
                ? 'Vidéo prête pour ce cours.'
                : 'Aucune vidéo vérifiée pour ce cours. Utilise le résumé et les exercices en attendant.',
        ];
    }

    private function ensureCourseLanguageVideo(Course $course, CuratedYouTubeCatalog $catalog, YouTubeService $youtube, string $language, string $track): void
    {
        $currentVideoId = app(YouTubeThumbnailService::class)->videoIdFromUrl($course->youtube_link);
        if (($course->youtube_metadata['language'] ?? null) === $language
            && $course->thumbnail_url
            && $course->youtube_link
            && $this->courseVideoValidationStatus($course, is_array($course->youtube_metadata) ? $course->youtube_metadata : []) === 'approved'
            && $this->videoMatchesCourse($course, is_array($course->youtube_metadata) ? $course->youtube_metadata : [], $currentVideoId)) {
            return;
        }

        if (! $course->subject) {
            return;
        }

        $video = $this->approvedVideoForCourse($course, $catalog, $language)
            ?? $catalog->resolve($course->title, $course->subject->slug, $language);

        if (! $video && ($course->youtube_metadata['source'] ?? null) === 'missing_exact_video') {
            return;
        }

        if (! $video || empty($video['thumbnail'])) {
            $video = $youtube->findBestVideo(
                $this->courseSearchTitle($course, $language),
                $course->subject->name,
                $track,
                $language,
                $course->subject->slug,
            );
        }

        if (! $video || empty($video['thumbnail'])) {
            return;
        }

        if (! $this->videoMatchesCourse($course, $video, $video['id'] ?? null)) {
            $course->forceFill([
                'youtube_link' => null,
                'thumbnail_url' => null,
                'youtube_metadata' => array_merge($course->youtube_metadata ?? [], [
                    'rejected_reason' => 'video_title_or_subject_does_not_match_course',
                    'last_checked_at' => now()->toISOString(),
                ]),
            ] + $this->videoValidationColumnsFor($video, $language, 'rejected'))->save();

            return;
        }

        $course->forceFill([
            'youtube_link' => $video['youtube_url'],
            'thumbnail_url' => $video['thumbnail'],
            'youtube_metadata' => array_merge($video, [
                'chapter' => $course->youtube_metadata['chapter'] ?? null,
                'language' => $language,
                'validation_status' => $this->videoValidationStatusFor($video),
            ]),
        ] + $this->videoValidationColumnsFor($video, $language))->save();
    }

    private function approvedVideoForCourse(Course $course, CuratedYouTubeCatalog $catalog, string $language): ?array
    {
        $videoId = $this->approvedVideoIdForSubject($course);

        if (! $videoId) {
            return null;
        }

        return array_merge($catalog->buildFromVideoId($videoId, $language, 'Approved BAC video'), [
            'source' => 'approved_subject_video',
            'relevance_score' => 100,
        ]);
    }

    private function videoValidationStatusFor(array $video): string
    {
        return in_array($video['source'] ?? null, ['approved_subject_video', 'curated_catalog'], true)
            ? 'approved'
            : 'pending_review';
    }

    private function courseVideoValidationStatus(Course $course, array $metadata): string
    {
        if (! empty($course->video_validation_status)) {
            return $course->video_validation_status;
        }

        if (! empty($metadata['validation_status'])) {
            return $metadata['validation_status'];
        }

        return in_array($metadata['source'] ?? null, ['approved_subject_video', 'curated_catalog'], true)
            ? 'approved'
            : 'unverified';
    }

    private function videoValidationColumnsFor(array $video, string $language, ?string $status = null): array
    {
        if (! $this->coursesHaveVideoValidationColumns()) {
            return [];
        }

        return [
            'video_validation_status' => $status ?? $this->videoValidationStatusFor($video),
            'matched_query' => $video['matched_query'] ?? null,
            'video_language_detected' => $video['language'] ?? $language,
        ];
    }

    private function coursesHaveVideoValidationColumns(): bool
    {
        static $hasColumns = null;

        return $hasColumns ??= Schema::hasColumn('courses', 'video_validation_status')
            && Schema::hasColumn('courses', 'matched_query')
            && Schema::hasColumn('courses', 'video_language_detected');
    }

    private function videoMatchesCourse(Course $course, array $metadata, ?string $videoId = null): bool
    {
        if (! $videoId || ! $course->subject) {
            return false;
        }

        if ($this->approvedVideoIdForSubject($course) === $videoId) {
            return true;
        }

        $haystack = $this->normalizeCourseText(implode(' ', [
            $metadata['title'] ?? '',
            $metadata['description'] ?? '',
            $metadata['channel'] ?? '',
        ]));
        $subjectProfile = $this->courseSubjectProfile($course->subject->slug);

        if ($haystack === '') {
            return false;
        }

        if ($this->containsAnyCourseTerm($haystack, $subjectProfile['negative'])) {
            return false;
        }

        if (! $this->containsAnyCourseTerm($haystack, $subjectProfile['positive'])) {
            return false;
        }

        return $this->courseTitleCoverage($course, $haystack) >= 0.45;
    }

    private function approvedVideoIdForSubject(Course $course): ?string
    {
        return match ($course->subject?->slug) {
            'arabe' => 'c0N2DTBSNVM',
            'islamic' => 'EbPavI4WJHs',
            'francais' => '2G7sehnMvvs',
            'histoire-geographie' => '6g-BVFH8kGA',
            'pc' => 'YCzE0EZvsC8',
            'math' => 'JNtJM-0jAQs',
            'svt' => 'YyyOP9paZXU',
            'philo' => 'WqpzKzS5rb0',
            default => null,
        };
    }

    private function courseTitleCoverage(Course $course, string $haystack): float
    {
        $titles = array_filter([$course->title, $course->title_ar ?? null]);

        return collect($titles)
            ->map(fn (string $title) => $this->titleCoverageFor($title, $haystack))
            ->max() ?? 0;
    }

    private function titleCoverageFor(string $title, string $haystack): float
    {
        $tokens = collect(preg_split('/[^\p{L}\p{N}]+/u', $this->normalizeCourseText($title)))
            ->filter(fn (string $token) => mb_strlen($token) >= 4)
            ->reject(fn (string $token) => in_array($token, ['cours', 'methode', 'method', 'regional', 'regionale', 'bac', 'maroc', 'شرح', 'درس', 'منهجية'], true))
            ->unique()
            ->values();

        if ($tokens->isEmpty()) {
            return 0;
        }

        $hits = $tokens->filter(fn (string $token) => str_contains($haystack, $token))->count();

        return $hits / $tokens->count();
    }

    private function courseSearchTitle(Course $course, string $language): string
    {
        return $language === 'ar' && $course->title_ar
            ? $course->title_ar
            : $course->title;
    }

    private function courseSubjectProfile(string $slug): array
    {
        return match ($slug) {
            'arabe' => [
                'positive' => ['arabe', 'arabic', 'العربية', 'اللغة العربية', 'النص', 'النحو', 'البلاغة'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt', 'math'],
            ],
            'islamic' => [
                'positive' => ['islamique', 'islamic', 'الإسلامية', 'التربية الإسلامية', 'اسلامية'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt', 'math'],
            ],
            'francais' => [
                'positive' => ['francais', 'français', 'production', 'langue francaise', 'اللغة الفرنسية'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt', 'math'],
            ],
            'histoire-geographie' => [
                'positive' => ['histoire', 'geographie', 'géographie', 'تاريخ', 'التاريخ', 'جغرافيا', 'الجغرافيا'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt', 'math'],
            ],
            'math' => [
                'positive' => ['math', 'mathematiques', 'mathématiques', 'رياضيات'],
                'negative' => ['svt', 'علوم الحياة', 'فلسفة'],
            ],
            'pc' => [
                'positive' => ['physique', 'chimie', 'فيزياء', 'كيمياء'],
                'negative' => ['svt', 'رياضيات', 'فلسفة'],
            ],
            'svt' => [
                'positive' => ['svt', 'علوم الحياة', 'علوم الأرض', 'الوراثة'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'فلسفة'],
            ],
            'philo' => [
                'positive' => ['philosophie', 'فلسفة', 'الفلسفة'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt'],
            ],
            'anglais' => [
                'positive' => ['anglais', 'english', 'الانجليزية', 'الإنجليزية'],
                'negative' => ['رياضيات', 'فيزياء', 'كيمياء', 'svt'],
            ],
            default => ['positive' => [$slug], 'negative' => []],
        };
    }

    private function containsAnyCourseTerm(string $haystack, array $terms): bool
    {
        return collect($terms)->contains(fn (string $term) => str_contains($haystack, $this->normalizeCourseText($term)));
    }

    private function normalizeCourseText(string $value): string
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

    public function updateProgress(
        Request $request,
        Course $course,
        StudentActivityService $activity,
        StudentPointsService $points,
        ReadinessService $readiness,
    ): JsonResponse {
        $validated = $request->validate([
            'seconds_watched' => ['required', 'integer', 'min:0'],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $existing = CourseProgress::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();
        $wasCompleted = (bool) $existing?->is_video_completed;
        $progressPercent = max($existing?->progress_percent ?? 0, $validated['progress_percent']);
        $secondsWatched = max($existing?->seconds_watched ?? 0, $validated['seconds_watched']);
        $isCompleted = $progressPercent >= 80;

        $progress = CourseProgress::updateOrCreate(
            ['student_id' => $student->id, 'course_id' => $course->id],
            [
                'seconds_watched' => $secondsWatched,
                'progress_percent' => $progressPercent,
                'is_video_completed' => $isCompleted,
                'last_watched_at' => now(),
            ],
        );

        $course->loadMissing('subject');
        $activity->record($student, 'course_progressed', $progress, $secondsWatched, [
            'course_id' => $course->id,
            'subject' => $course->subject?->slug,
            'progress_percent' => $progressPercent,
        ]);

        if ($isCompleted && ! $wasCompleted) {
            $points->award($student, 'course_completed', 40, $progress, [
                'subject' => $course->subject?->slug,
                'message' => 'Cours terminé.',
            ]);
        }

        $readiness->recalculate($student);

        return $this->success($progress, 'Progression enregistrée.');
    }
}
