<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LessonProgress;
use App\Models\PlannerEvent;
use App\Models\PlannerVideoRecommendation;
use App\Models\PlannerQuizAttempt;
use App\Models\HomeworkQuestion;
use App\Models\StudentDocument;
use App\Models\Student;
use App\Models\StudentLearningSession;
use App\Services\BluesMindService;
use App\Services\LearningContentPolicy;
use App\Services\PlannerQuizService;
use App\Services\StudentPointsService;
use App\Services\StudyScheduleGenerator;
use App\Services\YouTubeService;
use App\Services\YouTubeThumbnailService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PlannerController extends Controller
{
    use ApiResponse;

    public function youtubeSearch(Request $request, YouTubeService $youtube, LearningContentPolicy $policy): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:100'],
        ]);

        $student = $this->studentOrFail($request);
        $learnerLevel = $this->learnerLevelForSubject($student, $validated['subject']);
        $learningSession = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $validated['lesson_id'])
            ->first();
        $event = $this->plannerEventForLesson($student, $validated['lesson_id']);
        $chapter = (string) ($learningSession?->chapter ?? data_get($event?->metadata, 'chapter', ''));
        $courseLanguage = $policy->courseLanguage($validated['subject']);

        if ($learningSession?->video_id && $learningSession->video_title && $policy->videoMatchesLesson(
            ['title' => $learningSession->video_title, 'description' => '', 'channel' => 'Approved BAC video'],
            $validated['title'],
            $validated['subject'],
            $chapter,
            (int) $student->bac_year,
        )) {
            $embedUrl = "https://www.youtube-nocookie.com/embed/{$learningSession->video_id}?rel=0&modestbranding=1&enablejsapi=1";
            $recommendation = PlannerVideoRecommendation::updateOrCreate(
                ['lesson_id' => $validated['lesson_id'], 'learner_level' => $learnerLevel],
                [
                    'lesson_title' => $validated['title'],
                    'subject' => $validated['subject'],
                    'learner_level' => $learnerLevel,
                    'video_id' => $learningSession->video_id,
                    'title' => $learningSession->video_title ?: $validated['title'],
                    'channel' => 'Approved BAC video',
                    'thumbnail' => "https://img.youtube.com/vi/{$learningSession->video_id}/hqdefault.jpg",
                    'youtube_url' => "https://www.youtube.com/watch?v={$learningSession->video_id}",
                    'embed_url' => $embedUrl,
                    'duration_min' => 20,
                    'view_count' => 0,
                    'like_count' => 0,
                    'relevance_score' => 100,
                    'has_trusted_video' => true,
                    'is_approved' => true,
                    'fallback_reason' => null,
                    'metadata' => [
                        'id' => $learningSession->video_id,
                        'title' => $learningSession->video_title ?: $validated['title'],
                        'source' => 'learning_session_approved_video',
                        'embed_url' => $embedUrl,
                    ],
                    'searched_at' => now(),
                ],
            );

            return $this->success($recommendation->toStudentPayload());
        }

        $recommendation = PlannerVideoRecommendation::query()
            ->where('lesson_id', $validated['lesson_id'])
            ->where('learner_level', $learnerLevel)
            ->first();

        if ($recommendation?->embed_url && ! $policy->videoMatchesLesson(
            [
                'title' => (string) $recommendation->title,
                'description' => (string) data_get($recommendation->metadata, 'description', ''),
                'channel' => (string) $recommendation->channel,
                'matched_query' => (string) data_get($recommendation->metadata, 'matched_query', ''),
            ],
            $validated['title'],
            $validated['subject'],
            $chapter,
            (int) $student->bac_year,
        )) {
            if (! $recommendation->manual_override) {
                $recommendation->delete();
                $recommendation = null;
            } else {
                return $this->success($this->contentMismatchVideoPayload());
            }
        }

        if (! $recommendation || ! $recommendation->embed_url) {
            $video = $youtube->findBestPlannerVideo(
                $validated['title'],
                $validated['subject'],
                $learnerLevel,
                $courseLanguage,
                (int) $student->bac_year,
                (string) $student->track,
            );
            $isValidVideo = $video && ! empty($video['embed_url']) && ! empty($video['id']) && $policy->videoMatchesLesson(
                $video,
                $validated['title'],
                $validated['subject'],
                $chapter,
                (int) $student->bac_year,
            );
            $recommendation = PlannerVideoRecommendation::updateOrCreate([
                'lesson_id' => $validated['lesson_id'],
                'learner_level' => $learnerLevel,
            ], [
                'lesson_id' => $validated['lesson_id'],
                'lesson_title' => $validated['title'],
                'subject' => $validated['subject'],
                'learner_level' => $learnerLevel,
                'video_id' => $isValidVideo ? ($video['id'] ?? null) : null,
                'title' => $isValidVideo ? ($video['title'] ?? null) : null,
                'channel' => $video['channel'] ?? null,
                'thumbnail' => $video['thumbnail'] ?? null,
                'youtube_url' => $isValidVideo ? ($video['youtube_url'] ?? null) : null,
                'embed_url' => $isValidVideo ? ($video['embed_url'] ?? null) : null,
                'duration_min' => (int) ($video['duration_min'] ?? $video['duration_minutes'] ?? 0),
                'view_count' => (int) ($video['view_count'] ?? 0),
                'like_count' => (int) ($video['like_count'] ?? 0),
                'relevance_score' => $video['relevance_score'] ?? null,
                'has_trusted_video' => $isValidVideo,
                'is_approved' => $isValidVideo,
                'fallback_reason' => $isValidVideo ? ($video['fallback_reason'] ?? null) : 'Content mismatch detected.',
                'metadata' => $isValidVideo ? $video : [
                    ...($video ?? []),
                    'mismatch_reason' => 'Content mismatch detected.',
                    'expected_lesson_title' => $validated['title'],
                    'expected_subject' => $validated['subject'],
                    'expected_chapter' => $chapter,
                    'expected_level' => (int) $student->bac_year,
                ],
                'searched_at' => now(),
            ]);
        }

        return $this->success($recommendation->toStudentPayload());
    }

    private function plannerVideoLanguage(string $subject, ?Student $student = null): string
    {
        return app(LearningContentPolicy::class)->courseLanguage($subject);
    }

    private function contentMismatchVideoPayload(): array
    {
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
            'student_message' => 'Content mismatch detected.',
            'mismatch_detected' => true,
        ];
    }

    public function overrideVideo(string $lessonId, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lesson_title' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:100'],
            'video_id' => ['required_without:youtube_url', 'nullable', 'string', 'max:30'],
            'youtube_url' => ['required_without:video_id', 'nullable', 'url', 'max:500'],
            'title' => ['required', 'string', 'max:255'],
            'channel' => ['nullable', 'string', 'max:255'],
            'thumbnail' => ['nullable', 'url', 'max:500'],
            'duration_min' => ['nullable', 'integer', 'min:0', 'max:600'],
            'learner_level' => ['nullable', 'in:beginner,intermediate,advanced'],
        ]);

        $thumbnailService = app(YouTubeThumbnailService::class);
        $videoId = $validated['video_id'] ?? $thumbnailService->videoIdFromUrl($validated['youtube_url'] ?? '');
        abort_unless($videoId && $thumbnailService->isUsableVideoId($videoId), 422, 'Lien vidéo invalide.');

        $embedUrl = "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1";
        $youtubeUrl = $validated['youtube_url'] ?? "https://www.youtube.com/watch?v={$videoId}";
        $thumbnail = $thumbnailService->normalize($validated['thumbnail'] ?? null, $videoId);
        $learnerLevel = $validated['learner_level'] ?? 'intermediate';

        $recommendation = PlannerVideoRecommendation::updateOrCreate(
            ['lesson_id' => $lessonId, 'learner_level' => $learnerLevel],
            [
                'lesson_title' => $validated['lesson_title'],
                'subject' => $validated['subject'],
                'learner_level' => $learnerLevel,
                'video_id' => $videoId,
                'title' => $validated['title'],
                'channel' => $validated['channel'] ?? 'Professeur recommandé',
                'thumbnail' => $thumbnail,
                'youtube_url' => $youtubeUrl,
                'embed_url' => $embedUrl,
                'duration_min' => $validated['duration_min'] ?? 0,
                'view_count' => 0,
                'like_count' => 0,
                'relevance_score' => 100,
                'has_trusted_video' => true,
                'manual_override' => true,
                'is_approved' => true,
                'override_user_id' => $request->user()->id,
                'fallback_reason' => null,
                'metadata' => [
                    'source' => 'manual_override',
                    'approved_by' => $request->user()->id,
                ],
                'searched_at' => now(),
                'approved_at' => now(),
            ],
        );

        return $this->success($recommendation->toStudentPayload(), 'Vidéo recommandée mise à jour.');
    }

    public function saveProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:20'],
            'video_id' => ['nullable', 'string', 'max:20'],
            'video_position_sec' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:not_started,in_progress,completed,quiz_failed'],
            'minutes_studied' => ['nullable', 'integer', 'min:0'],
        ]);

        $student = $this->studentOrFail($request);
        $existing = $this->lessonProgress($student, $validated['lesson_id']);

        if (($validated['status'] ?? null) === 'completed' && ! $existing?->quiz_unlocked_at) {
            return $this->error('La leçon ne peut être terminée qu’après la vidéo complète et le quiz.', 423);
        }

        LessonProgress::updateOrCreate(
            [
                'student_id' => $student->id,
                'lesson_id' => $validated['lesson_id'],
            ],
            [
                'video_id' => $validated['video_id'] ?? null,
                'video_position_sec' => $validated['video_position_sec'] ?? 0,
                'status' => $validated['status'],
                'minutes_studied' => $validated['minutes_studied'] ?? 0,
            ],
        );

        if ($validated['status'] === 'completed') {
            PlannerEvent::query()
                ->where('student_id', $student->id)
                ->where('lesson_id', $validated['lesson_id'])
                ->update(['status' => 'completed', 'progress_percent' => 100]);

            app(StudyScheduleGenerator::class)->markCompleted($student, $validated['lesson_id']);
        }

        return $this->success(null, 'Progression sauvegardée.');
    }

    public function startVideo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:40'],
            'video_id' => ['nullable', 'string', 'max:30'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:21600'],
        ]);

        $student = $this->studentOrFail($request);
        $progress = LessonProgress::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $validated['lesson_id']],
            [
                'video_id' => $validated['video_id'] ?? null,
                'duration_seconds' => max(1, (int) ($validated['duration_seconds'] ?? 1800)),
                'status' => 'in_progress',
                'started_at' => now(),
            ],
        );

        PlannerEvent::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $validated['lesson_id'])
            ->update(['status' => 'in_progress', 'progress_percent' => 5]);

        return $this->success($this->videoProgressPayload($progress->refresh()));
    }

    public function updateVideoProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:40'],
            'video_id' => ['nullable', 'string', 'max:30'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:21600'],
            'position_seconds' => ['required', 'integer', 'min:0', 'max:21600'],
            'watched_seconds' => ['required', 'integer', 'min:0', 'max:21600'],
            'inactive_seconds' => ['nullable', 'integer', 'min:0', 'max:21600'],
            'tab_switch_count' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'skip_attempts' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ]);

        $student = $this->studentOrFail($request);
        $progress = $this->lessonProgress($student, $validated['lesson_id']);
        $duration = max(1, (int) $validated['duration_seconds']);
        $watched = min($duration, max((int) ($progress?->watched_seconds ?? 0), (int) $validated['watched_seconds']));
        $inactive = max((int) ($progress?->inactive_seconds ?? 0), (int) ($validated['inactive_seconds'] ?? 0));
        $focus = $duration > 0 ? max(0, min(100, (int) round((($watched - $inactive) / $duration) * 100))) : 100;

        $progress = LessonProgress::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $validated['lesson_id']],
            [
                'video_id' => $validated['video_id'] ?? $progress?->video_id,
                'duration_seconds' => $duration,
                'watched_seconds' => $watched,
                'max_position_seconds' => max((int) ($progress?->max_position_seconds ?? 0), (int) $validated['position_seconds']),
                'video_position_sec' => (int) $validated['position_seconds'],
                'minutes_studied' => (int) floor($watched / 60),
                'focus_percentage' => $focus,
                'inactive_seconds' => $inactive,
                'tab_switch_count' => max((int) ($progress?->tab_switch_count ?? 0), (int) ($validated['tab_switch_count'] ?? 0)),
                'skip_attempts' => max((int) ($progress?->skip_attempts ?? 0), (int) ($validated['skip_attempts'] ?? 0)),
                'status' => $progress?->completed_at ? $progress->status : 'in_progress',
                'started_at' => $progress?->started_at ?? now(),
            ],
        );

        PlannerEvent::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $validated['lesson_id'])
            ->update(['status' => 'in_progress', 'progress_percent' => min(95, (int) round(($watched / $duration) * 100))]);

        return $this->success($this->videoProgressPayload($progress->refresh()));
    }

    public function finishVideo(Request $request, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:40'],
            'video_id' => ['nullable', 'string', 'max:30'],
            'duration_seconds' => ['required', 'integer', 'min:1', 'max:21600'],
            'watched_seconds' => ['required', 'integer', 'min:0', 'max:21600'],
            'position_seconds' => ['nullable', 'integer', 'min:0', 'max:21600'],
        ]);

        $student = $this->studentOrFail($request);
        $progress = $this->lessonProgress($student, $validated['lesson_id']);
        $duration = max(1, (int) $validated['duration_seconds']);
        $watched = min($duration, max((int) ($progress?->watched_seconds ?? 0), (int) $validated['watched_seconds']));
        $required = $this->requiredWatchSeconds($duration);

        if ($watched < $required) {
            return $this->error("Regarde toute la vidéo avant de débloquer le quiz. {$watched}/{$duration}s validées.", 423);
        }

        $progress = LessonProgress::updateOrCreate(
            ['student_id' => $student->id, 'lesson_id' => $validated['lesson_id']],
            [
                'video_id' => $validated['video_id'] ?? $progress?->video_id,
                'duration_seconds' => $duration,
                'watched_seconds' => $watched,
                'max_position_seconds' => max((int) ($progress?->max_position_seconds ?? 0), (int) ($validated['position_seconds'] ?? $duration)),
                'video_position_sec' => (int) ($validated['position_seconds'] ?? $duration),
                'minutes_studied' => (int) ceil($watched / 60),
                'focus_percentage' => $this->focusPercentage($duration, $watched, (int) ($progress?->inactive_seconds ?? 0)),
                'status' => 'in_progress',
                'started_at' => $progress?->started_at ?? now(),
                'completed_at' => $progress?->completed_at ?? now(),
                'quiz_unlocked_at' => $progress?->quiz_unlocked_at ?? now(),
            ],
        );

        PlannerEvent::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $validated['lesson_id'])
            ->update([
                'status' => 'in_progress',
                'progress_percent' => 100,
                'metadata->quiz_unlocked' => true,
            ]);

        $points->award($student, 'lesson_video_completed', 20, $progress, [
            'lesson_id' => $validated['lesson_id'],
            'video_id' => $validated['video_id'] ?? null,
            'watched_seconds' => $watched,
            'duration_seconds' => $duration,
        ]);

        return $this->success([
            ...$this->videoProgressPayload($progress->refresh()),
            'next_exercises' => $this->lessonExercisesPayload($student, $validated['lesson_id']),
        ], 'Vidéo terminée. Quiz débloqué.');
    }

    public function getProgress(Request $request): JsonResponse
    {
        $student = $this->studentOrFail($request);

        return $this->success($this->plannerProgressPayload($student));
    }

    private function plannerProgressPayload(Student $student)
    {
        $progress = LessonProgress::query()
            ->where('student_id', $student->id)
            ->get([
                'lesson_id',
                'video_id',
                'video_position_sec',
                'duration_seconds',
                'watched_seconds',
                'max_position_seconds',
                'status',
                'minutes_studied',
                'focus_percentage',
                'inactive_seconds',
                'tab_switch_count',
                'skip_attempts',
                'completed_at',
                'quiz_unlocked_at',
            ])
            ->keyBy('lesson_id');

        return $progress;
    }

    public function lessonExercises(Request $request, string $lessonId): JsonResponse
    {
        $student = $this->studentOrFail($request);

        if (! $this->studentOwnsPlannerLesson($student, $lessonId)) {
            return $this->error('Leçon introuvable pour ce profil.', 404);
        }

        if (! $this->videoCompleted($student, $lessonId)) {
            return $this->error('Termine d’abord la vidéo pour débloquer les exercices.', 423);
        }

        return $this->success($this->lessonExercisesPayload($student, $lessonId));
    }

    public function submitLessonHomework(Request $request, string $lessonId, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'answers_text' => ['nullable', 'string', 'max:6000'],
            'attachments' => ['required', 'array', 'min:1', 'max:5'],
            'attachments.*' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        $student = $this->studentOrFail($request);
        $event = $this->plannerEventForLesson($student, $lessonId);

        if (! $event) {
            return $this->error('Leçon introuvable pour ce profil.', 404);
        }

        if (! $this->videoCompleted($student, $lessonId)) {
            return $this->error('Termine d’abord la vidéo avant de soumettre le devoir.', 423);
        }

        $attachments = collect($request->file('attachments', []))
            ->map(fn ($file) => $this->storeHomeworkAttachment($file))
            ->values()
            ->all();
        $extracted = trim((string) ($validated['answers_text'] ?? ''));
        $status = $extracted !== '' ? 'ocr_extracted' : 'pending_ocr_provider';
        $score = $this->homeworkScoreEstimate($extracted);
        $feedback = $this->homeworkFeedbackPayload($event, $attachments, $extracted, $status, $score);

        $homework = HomeworkQuestion::create([
            'student_id' => $student->id,
            'subject' => $event->subject?->name ?? $event->learningSession?->subject ?? 'Bac',
            'level' => $student->level,
            'question' => 'Planner homework submission: ' . $event->title,
            'attachment_path' => data_get($attachments, '0.path'),
            'attachment_name' => collect($attachments)->pluck('name')->implode(', '),
            'attachment_mime' => data_get($attachments, '0.mime'),
            'attachment_excerpt' => $extracted !== '' ? mb_substr($extracted, 0, 4500) : null,
            'correction_status' => $status,
            'extracted_answer' => $extracted !== '' ? $extracted : null,
            'score_percentage' => $score,
            'correction_feedback' => $feedback,
            'ai_response' => $feedback['summary'],
        ]);

        $points->award($student, 'homework_submitted', 30, $homework, [
            'lesson_id' => $lessonId,
            'subject' => $homework->subject,
            'message' => 'Devoir manuscrit soumis.',
        ]);

        if ($score !== null && $score > 90) {
            $points->award($student, 'homework_high_score', 100, $homework, [
                'lesson_id' => $lessonId,
                'subject' => $homework->subject,
                'score_percentage' => $score,
                'message' => 'Score devoir supérieur à 90%.',
            ]);
        }

        $studentPoints = $points->syncAggregate($student);

        return $this->success([
            'homework' => $homework,
            'feedback' => $feedback,
            'student_points' => [
                'total_points' => $studentPoints->total_points,
                'coins' => $studentPoints->coins ?? 0,
                'badges' => $studentPoints->badge_data ?? [],
                'streak_days' => $studentPoints->streak_days,
            ],
        ], 'Devoir reçu. Correction OCR enregistrée.', 201);
    }

    public function checkLessonExercise(Request $request, string $lessonId, BluesMindService $ai): JsonResponse
    {
        $validated = $request->validate([
            'exercise_id' => ['required', 'string', 'max:80'],
            'exercise_question' => ['nullable', 'string', 'max:2000'],
            'answer_text' => ['nullable', 'string', 'max:6000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        $student = $this->studentOrFail($request);
        $event = $this->plannerEventForLesson($student, $lessonId);

        if (! $event) {
            return $this->error('Leçon introuvable pour ce profil.', 404);
        }

        if (! $this->videoCompleted($student, $lessonId)) {
            return $this->error('Termine d’abord la vidéo avant de corriger les exercices.', 423);
        }

        $answer = trim((string) ($validated['answer_text'] ?? ''));
        $attachment = $request->hasFile('attachment')
            ? $this->storeHomeworkAttachment($request->file('attachment'))
            : null;

        if ($answer === '' && $attachment) {
            return $this->success($this->pendingOcrExerciseCorrection($event, $attachment), 'Réponse reçue. OCR en attente.');
        }

        if ($answer === '') {
            return $this->error('Écris une réponse ou importe une photo/PDF de ton travail.', 422);
        }

        return $this->success(
            $this->evaluateLessonExerciseAnswer(
                $student,
                $event,
                (string) $validated['exercise_id'],
                $answer,
                $attachment,
                $ai,
                $validated['exercise_question'] ?? null,
            ),
            'Correction générée.',
        );
    }

    public function quizQuestions(Request $request, PlannerQuizService $quiz, LearningContentPolicy $policy): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:100'],
        ]);

        $student = $this->studentOrFail($request);

        if (! $this->quizIsUnlocked($student, $validated['lesson_id'], $validated['subject'])) {
            return $this->error('Termine d’abord ta session focus, puis le quiz sera débloqué.', 423);
        }

        $contentLanguage = $policy->quizLanguage($validated['subject']);

        return $this->success([
            'lesson_id' => $validated['lesson_id'],
            'content_language' => $contentLanguage,
            'questions' => $quiz->questions($validated['lesson_id'], $validated['title'], $validated['subject'], $contentLanguage),
        ]);
    }

    public function submitQuiz(Request $request, PlannerQuizService $quiz, StudentPointsService $points, LearningContentPolicy $policy): JsonResponse
    {
        $validated = $request->validate([
            'lesson_id' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:100'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => ['required', 'string'],
            'answers.*.selected_answer' => ['nullable', 'string'],
        ]);

        $student = $this->studentOrFail($request);

        if (! $this->quizIsUnlocked($student, $validated['lesson_id'], $validated['subject'])) {
            return $this->error('Termine d’abord ta session focus, puis valide ton quiz.', 423);
        }

        $contentLanguage = $policy->quizLanguage($validated['subject']);
        $questions = $quiz->questions($validated['lesson_id'], $validated['title'], $validated['subject'], $contentLanguage);
        $evaluation = $quiz->evaluate($questions, $validated['answers']);
        $scoreResult = $evaluation['score_result'];
        $status = $scoreResult['score_pct'] >= 70 ? 'completed' : 'quiz_failed';

        $attempt = PlannerQuizAttempt::create([
            'student_id' => $student->id,
            'lesson_id' => $validated['lesson_id'],
            'subject' => $validated['subject'],
            'lesson_title' => $validated['title'],
            'score_percentage' => $scoreResult['score_pct'],
            'points_earned' => $scoreResult['points'],
            'answers' => $evaluation['answers'],
            'score_result' => $scoreResult,
            'completed_at' => now(),
        ]);

        LessonProgress::updateOrCreate(
            [
                'student_id' => $student->id,
                'lesson_id' => $validated['lesson_id'],
            ],
            [
                'status' => $status,
                'minutes_studied' => LessonProgress::query()
                    ->where('student_id', $student->id)
                    ->where('lesson_id', $validated['lesson_id'])
                    ->value('minutes_studied') ?? 0,
            ],
        );

        $points->award($student, 'planner_quiz_completed', $scoreResult['points'], $attempt, [
            'lesson_id' => $validated['lesson_id'],
            'subject' => $validated['subject'],
            'score_pct' => $scoreResult['score_pct'],
        ]);

        $studentPoints = $points->syncAggregate($student);

        if ($status === 'completed') {
            PlannerEvent::query()
                ->where('student_id', $student->id)
                ->where('lesson_id', $validated['lesson_id'])
                ->update(['status' => 'completed', 'progress_percent' => 100]);

            app(StudyScheduleGenerator::class)->markCompleted($student, $validated['lesson_id']);
        }

        return $this->success([
            ...$scoreResult,
            'points_earned' => $scoreResult['points'],
            'answers' => $evaluation['answers'],
            'lesson_status' => $status,
            'student_points' => [
                'total_points' => $studentPoints->total_points,
                'streak_days' => $studentPoints->streak_days,
                'level' => max(1, intdiv($studentPoints->total_points, 100) + 1),
            ],
        ]);
    }

    public function stats(Request $request, StudentPointsService $points): JsonResponse
    {
        $student = $this->studentOrFail($request);

        return $this->success($this->plannerStatsPayload($student, $points));
    }

    private function plannerStatsPayload(Student $student, StudentPointsService $points): array
    {
        $studentPoints = $points->syncAggregate($student);
        $completed = LessonProgress::query()
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->count();

        return [
            'total_points' => $studentPoints->total_points,
            'streak_days' => $studentPoints->streak_days,
            'level' => max(1, intdiv($studentPoints->total_points, 100) + 1),
            'sessions_completed' => $completed,
            'next_level_points' => (intdiv($studentPoints->total_points, 100) + 1) * 100,
        ];
    }

    public function sessions(Request $request, StudyScheduleGenerator $generator, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,completed,in_progress,not_started,quiz_failed'],
            'type' => ['nullable', 'in:all,lesson,practice,revision,exercises,quiz,mock_exam,mixed_review,exam_prep,national_exam,school_exam,deep_study,ai_quiz,weak_subject'],
        ]);

        $student = $this->studentOrFail($request);
        $from = Carbon::parse($validated['from'] ?? now()->startOfWeek()->toDateString())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? $from->copy()->addDays(6)->toDateString())->endOfDay();

        if (! Schema::hasTable('planner_events')) {
            return $this->success([
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'profile' => [
                    'bac_year' => $student->bac_year,
                    'track' => $student->track,
                    'city' => $student->city,
                    'arrival_home_time' => $student->arrival_home_time ? substr((string) $student->arrival_home_time, 0, 5) : null,
                    'school_days' => $student->school_days ?? [1, 2, 3, 4, 5, 6],
                    'target_grade' => $student->target_grade,
                    'selected_subjects' => $this->studentSubjects($student),
                ],
                'sessions' => [],
                'setup_required' => 'Run php artisan migrate to create planner_events.',
            ]);
        }

        $this->ensurePlannerEventsForRange($student, $from, $to, $generator);
        $student->refresh();
        $cacheKey = $this->plannerSessionsCacheKey($student, $from, $to, $validated);
        $sessions = Cache::remember($cacheKey, now()->addSeconds(60), fn () => $this->plannerSessionsPayload($student, $from, $to, $validated));
        $sessions = $sessions instanceof \Illuminate\Support\Collection ? $sessions->values()->all() : array_values((array) $sessions);

        return $this->success([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'profile' => [
                'bac_year' => $student->bac_year,
                'track' => $student->track,
                'city' => $student->city,
                'arrival_home_time' => $student->arrival_home_time ? substr((string) $student->arrival_home_time, 0, 5) : null,
                'school_days' => $student->school_days ?? [1, 2, 3, 4, 5, 6],
                'target_grade' => $student->target_grade,
                'selected_subjects' => $this->studentSubjects($student),
            ],
            'sessions' => $sessions,
            'progress' => $this->plannerProgressPayload($student),
            'stats' => $this->plannerStatsPayload($student, $points),
            'cached_for_seconds' => 60,
        ]);
    }

    private function ensurePlannerEventsForRange(Student $student, Carbon $from, Carbon $to, StudyScheduleGenerator $generator): void
    {
        $hasEvents = PlannerEvent::query()
            ->where('student_id', $student->id)
            ->whereBetween('start_time', [$from, $to])
            ->exists();

        if (! $hasEvents) {
            $generator->generateWeek($student, $from->copy());
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function plannerSessionsCacheKey(Student $student, Carbon $from, Carbon $to, array $filters): string
    {
        return 'planner:sessions:' . implode(':', [
            $student->id,
            $from->toDateString(),
            $to->toDateString(),
            md5(json_encode([
                'q' => $filters['q'] ?? null,
                'status' => $filters['status'] ?? 'all',
                'type' => $filters['type'] ?? 'all',
            ]) ?: ''),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function plannerSessionsPayload(Student $student, Carbon $from, Carbon $to, array $filters)
    {
        $events = PlannerEvent::query()
            ->with(['subject', 'learningSession', 'course.teacher', 'exercise'])
            ->where('student_id', $student->id)
            ->whereBetween('start_time', [$from, $to])
            ->orderBy('start_time')
            ->get();

        if ($events->isNotEmpty()) {
            return $events
                ->map(fn (PlannerEvent $event) => $this->plannerEventPayload($event))
                ->filter(fn (array $session) => $this->plannerSessionMatches($session, $from, $to, $filters))
                ->values()
                ->all();
        }

        $progress = LessonProgress::query()
            ->where('student_id', $student->id)
            ->get(['lesson_id', 'status', 'minutes_studied'])
            ->keyBy('lesson_id');
        $rawSessions = collect($student->schedule_data['sessions'] ?? []);

        if ($rawSessions->isEmpty()) {
            $rawSessions = collect($this->fallbackPlannerSessions($student, $from, $to));
        }

        return $rawSessions
            ->map(fn (array $session) => $this->plannerSessionPayload($student, $session, $progress))
            ->filter(fn (array $session) => $this->plannerSessionMatches($session, $from, $to, $filters))
            ->sortBy(fn (array $session) => "{$session['date']} {$session['start']}")
            ->values()
            ->all();
    }

    private function plannerEventPayload(PlannerEvent $event): array
    {
        $lesson = $event->learningSession;
        $course = $event->course;
        $subject = $event->subject;
        $policy = app(LearningContentPolicy::class);
        $subjectName = (string) ($subject?->name ?? $lesson?->subject ?? '');
        $lessonName = (string) (data_get($event->metadata, 'lesson_title') ?? $event->title);
        $chapter = $this->plannerChapterForEvent($event, $lessonName);

        return [
            'id' => 'planner-event-' . $event->id,
            'planner_event_id' => $event->id,
            'date' => $event->start_time->toDateString(),
            'start' => $event->start_time->format('H:i'),
            'end' => $event->end_time->format('H:i'),
            'slot' => $event->start_time->format('H:i') . '-' . $event->end_time->format('H:i'),
            'subject' => $subject?->name ?? $lesson?->subject ?? '',
            'subject_name' => $subject?->name_ar ?? $subject?->name ?? $lesson?->subject ?? '',
            'subject_en' => $lesson?->subject ?? $subject?->name ?? '',
            'subject_icon' => data_get($lesson?->metadata, 'subject_icon'),
            'coefficient' => data_get($lesson?->metadata, 'coefficient'),
            'label' => $event->title,
            'lesson_ids' => [$event->lesson_id],
            'learning_session_id' => $event->student_learning_session_id,
            'lesson_name' => $lessonName,
            'course_id' => $event->course_id,
            'exercise_id' => $event->exercise_id,
            'exercise_set_id' => $event->exercise_set_id,
            'quiz_id' => $event->quiz_id,
            'chapter' => $chapter,
            'session_number' => $lesson?->session_number,
            'type' => $event->event_type,
            'is_day_off' => (bool) data_get($event->metadata, 'is_day_off', false),
            'timezone' => data_get($event->metadata, 'timezone', 'Africa/Casablanca'),
            'status' => $event->status,
            'minutes_studied' => 0,
            'priority_score' => (float) $event->priority_score,
            'xp_reward' => $event->xp_reward,
            'progress_percent' => $event->progress_percent,
            'objectives' => $this->plannerObjectivesForEvent($event, $lessonName),
            'resources' => $event->resources ?? [],
            'teacher' => data_get($event->metadata, 'teacher') ?? $course?->teacher?->name,
            'class_time' => data_get($event->metadata, 'class_time'),
            'revision_time' => $event->start_time->format('H:i') . ' - ' . $event->end_time->format('H:i'),
            'estimated_completion_minutes' => max(1, $event->start_time->diffInMinutes($event->end_time)),
            'course_video' => [
                'url' => $course?->youtube_link,
                'title' => $event->title,
                'embed_url' => data_get($course?->youtube_metadata, 'embed_url'),
                'thumbnail' => $course?->thumbnail_url,
            ],
            'summary' => $course?->description,
            'pdf_url' => $course?->pdf_url,
            'content_language' => $policy->courseLanguage($subjectName),
            'course_language' => $policy->courseLanguage($subjectName),
            'exercise_language' => $policy->exerciseLanguage($subjectName),
            'quiz_language' => $policy->quizLanguage($subjectName),
            'exam_practice_label' => $policy->examPracticeLabel((int) $event->student->bac_year),
        ];
    }

    private function plannerChapterForEvent(PlannerEvent $event, string $lessonName): ?string
    {
        $lessonChapter = $event->learningSession?->chapter;
        $normalizedTitle = $this->normalizePlannerText($lessonName . ' ' . ($event->course?->title ?? '') . ' ' . ($event->course?->title_ar ?? ''));
        $normalizedChapter = $this->normalizePlannerText((string) $lessonChapter);

        if (str_contains($normalizedTitle, 'integral')) {
            return 'Fonctions intégrales';
        }

        if (str_contains($normalizedTitle, 'derive') || str_contains($normalizedTitle, 'derivative') || str_contains($normalizedTitle, 'differentiation')) {
            return 'Dérivation';
        }

        if (str_contains($normalizedTitle, 'limite') || str_contains($normalizedTitle, 'limits') || str_contains($normalizedTitle, 'continuity')) {
            return 'Limites et continuité';
        }

        return $normalizedChapter !== '' ? $lessonChapter : null;
    }

    private function plannerObjectivesForEvent(PlannerEvent $event, string $lessonName): array
    {
        $objectives = collect($event->objectives ?? [])
            ->filter(fn ($objective) => is_string($objective) && trim($objective) !== '')
            ->values();

        $normalizedLesson = $this->normalizePlannerText($lessonName);
        $hasMismatch = $objectives->contains(function (string $objective) use ($normalizedLesson) {
            $normalizedObjective = $this->normalizePlannerText($objective);

            return (str_contains($normalizedLesson, 'integral') || str_contains($normalizedLesson, 'integrales'))
                && (str_contains($normalizedObjective, 'derivative') || str_contains($normalizedObjective, 'derive') || str_contains($normalizedObjective, 'differentiation'));
        });

        if ($objectives->isEmpty() || $hasMismatch) {
            return ['Study ' . $lessonName];
        }

        return $objectives->all();
    }

    private function normalizePlannerText(?string $value): string
    {
        $value = mb_strtolower((string) $value);
        $value = strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private function lessonExercisesPayload(Student $student, string $lessonId): array
    {
        $event = PlannerEvent::query()
            ->with(['course.subject', 'course.exercises'])
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->latest()
            ->first();

        $course = $event?->course;

        if (! $course) {
            return [
                'source' => 'missing_course',
                'items' => [],
                'ai_generation' => null,
            ];
        }

        $contentLanguage = app(LearningContentPolicy::class)->exerciseLanguage($course->subject?->name ?? $event->subject?->name ?? $event->learningSession?->subject ?? '');
        $teacherExercises = $course->exercises
            ->sortBy('sort_order')
            ->values()
            ->filter(fn ($exercise) => is_array($exercise->options) && count($exercise->options) >= 2 && $exercise->correct_answer)
            ->map(fn ($exercise) => [
                'id' => $exercise->id,
                'type' => 'mcq',
                'question' => $this->localizedExerciseQuestion($exercise, $contentLanguage),
                'options' => array_values($exercise->options ?? []),
                'correct_answer' => $exercise->correct_answer,
                'points' => $exercise->points,
                'difficulty' => $exercise->difficulty,
                'difficulty_key' => $this->difficultyKey($exercise->difficulty),
                'source' => 'teacher',
                'source_label_key' => 'teacherExercise',
                'content_language' => $contentLanguage,
            ])
            ->all();
        $documentCount = StudentDocument::query()
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->count();

        $generatedExercises = $teacherExercises ? [] : $this->generatedLessonExercises($student, $event, $course);

        return [
            'source' => $teacherExercises ? 'teacher_exercises' : ($documentCount > 0 ? 'documents' : 'ai_generated'),
            'items' => $teacherExercises ?: $generatedExercises,
            'documents_count' => $documentCount,
            'ai_generation' => [
                'course_id' => $course->id,
                'lesson_title' => $event->title,
                'subject' => $course->subject?->name,
                'summary' => $course->description,
                'language' => $contentLanguage,
                'recommended_type' => 'quiz',
                'recommended_difficulty' => 'adaptive',
                'recommended_count' => 3,
            ],
        ];
    }

    private function generatedLessonExercises(Student $student, PlannerEvent $event, $course): array
    {
        $language = app(LearningContentPolicy::class)->exerciseLanguage($course->subject?->name ?? $event->learningSession?->subject ?? '');
        $title = (string) (data_get($event->metadata, 'lesson_title') ?? $event->title);
        $subject = $course->subject?->name ?? $event->learningSession?->subject ?? 'Bac';
        $context = $this->lessonExerciseContext($event, $course, $title);
        $concepts = $this->lessonExerciseConcepts($context, $subject, $language);

        if ($language === 'ar' && $this->isPersonConceptLesson($context)) {
            return $this->decorateGeneratedExercises($event, 'ar', [
                ['ما القضية المركزية التي يعالجها درس «مفهوم الشخص»؟', ['علاقة الشخص بالهوية والوعي والمسؤولية', 'طريقة كتابة المقال الفلسفي فقط', 'حفظ تعريف الإشكالية', 'منهجية تحليل النص'], 'علاقة الشخص بالهوية والوعي والمسؤولية', 'medium'],
                ['عندما نربط الشخص بالهوية فإننا نبحث أساسا في:', ['ما يجعل الشخص هو نفسه رغم تغير الزمن', 'كيفية صياغة مقدمة إنشائية', 'عدد فقرات العرض', 'ترتيب عناصر المقال'], 'ما يجعل الشخص هو نفسه رغم تغير الزمن', 'medium'],
                ['يرتبط مفهوم المسؤولية في درس الشخص بفكرة:', ['قدرة الشخص على الوعي بأفعاله وتحمل نتائجها', 'تجنب مناقشة المواقف الفلسفية', 'حفظ خطوات المنهجية فقط', 'كتابة خاتمة جاهزة'], 'قدرة الشخص على الوعي بأفعاله وتحمل نتائجها', 'adaptive'],
            ]);
        }

        if ($language === 'en') {
            return $this->decorateGeneratedExercises($event, 'en', [
                ["Which concept is central to the lesson '{$title}'?", [$concepts[0], 'An unrelated methodology topic', 'Only exam formatting', 'A random subject'], $concepts[0], 'medium'],
                ["Which idea must your answer stay connected to?", [$concepts[1], 'A generic essay plan', 'A different chapter', 'The title only'], $concepts[1], 'adaptive'],
                ["What proves that the answer matches this lesson?", ["It uses the lesson terms: {$concepts[0]} and {$concepts[1]}", 'It discusses another chapter', 'It ignores the lesson content', 'It only repeats generic advice'], "It uses the lesson terms: {$concepts[0]} and {$concepts[1]}", 'easy'],
            ]);
        }

        if ($language === 'ar') {
            return $this->decorateGeneratedExercises($event, 'ar', [
                ["أي مفهوم يرتبط مباشرة بدرس «{$title}»؟", [$concepts[0], 'منهجية كتابة المقال', 'موضوع من فصل آخر', 'تعريف عام خارج الدرس'], $concepts[0], 'medium'],
                ['ما الفكرة التي يجب أن يبقى الجواب مرتبطا بها؟', [$concepts[1], 'الإشكالية الفلسفية العامة', 'خطة المقال فقط', 'حفظ العنوان دون شرح'], $concepts[1], 'adaptive'],
                ['متى يكون الجواب مطابقا للدرس؟', ["عندما يستعمل مصطلحات الدرس مثل {$concepts[0]} و{$concepts[1]}", 'عندما يناقش منهجية عامة غير مذكورة', 'عندما يغير موضوع الدرس', 'عندما يتجنب مفاهيم الدرس'], "عندما يستعمل مصطلحات الدرس مثل {$concepts[0]} و{$concepts[1]}", 'easy'],
            ]);
        }

        return $this->decorateGeneratedExercises($event, 'fr', [
            ["Quel concept est directement lié à la leçon « {$title} » ?", [$concepts[0], 'Une méthodologie générique', 'Un autre chapitre', 'Un sujet au hasard'], $concepts[0], 'medium'],
            ['Quelle idée doit guider la réponse ?', [$concepts[1], 'Un plan de dissertation sans lien', 'Une autre matière', 'Le titre seulement'], $concepts[1], 'adaptive'],
            ['Une réponse correspond à la leçon quand elle :', ["Utilise les notions du cours : {$concepts[0]} et {$concepts[1]}", 'Parle d’un autre chapitre', 'Ignore les notions du cours', 'Donne seulement une méthode générale'], "Utilise les notions du cours : {$concepts[0]} et {$concepts[1]}", 'easy'],
        ]);
    }

    private function lessonExerciseContext(PlannerEvent $event, $course, string $title): string
    {
        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];

        return $this->normalizePlannerText(implode(' ', array_filter([
            $title,
            $event->learningSession?->title,
            $event->learningSession?->chapter,
            data_get($event->metadata, 'original_lesson_title'),
            $course->title,
            $course->title_ar,
            $course->description,
            $metadata['title'] ?? null,
            $metadata['description'] ?? null,
            $metadata['chapter'] ?? null,
        ])));
    }

    private function lessonExerciseConcepts(string $context, string $subject, string $language): array
    {
        if ($this->isPersonConceptLesson($context)) {
            return ['الشخص والهوية', 'الشخص والوعي', 'الشخص والمسؤولية'];
        }

        $pairs = [
            ['integral', $language === 'ar' ? ['الدالة الأصلية', 'التكامل المحدد', 'حساب المساحة'] : ['fonction primitive', 'intégrale définie', 'calcul d’aire']],
            ['derive', $language === 'ar' ? ['العدد المشتق', 'الدالة المشتقة', 'المماس'] : ['nombre dérivé', 'fonction dérivée', 'tangente']],
            ['limite', $language === 'ar' ? ['النهاية', 'الاتصال', 'السلوك قرب نقطة'] : ['limite', 'continuité', 'comportement au voisinage']],
        ];

        foreach ($pairs as [$needle, $concepts]) {
            if (str_contains($context, $needle)) {
                return $concepts;
            }
        }

        $titleConcept = trim((string) preg_replace('/\s+/u', ' ', $subject));

        return $language === 'ar'
            ? [$titleConcept ?: 'مفهوم الدرس', 'مصطلحات الدرس الأساسية', 'الأفكار الواردة في الفيديو']
            : [$titleConcept ?: 'notion de la leçon', 'vocabulaire exact du cours', 'idées vues dans la vidéo'];
    }

    private function isPersonConceptLesson(string $context): bool
    {
        return str_contains($context, 'مفهوم الشخص')
            || (str_contains($context, 'الشخص') && (str_contains($context, 'الهوية') || str_contains($context, 'الوعي') || str_contains($context, 'المسؤولية')));
    }

    private function decorateGeneratedExercises(PlannerEvent $event, string $language, array $items): array
    {
        return collect($items)->values()->map(fn (array $item, int $index) => [
            'id' => "ai-{$event->lesson_id}-" . ($index + 1),
            'type' => 'mcq',
            'question' => $item[0],
            'options' => $item[1],
            'correct_answer' => $item[2],
            'points' => $index === 0 ? 10 : ($index === 1 ? 15 : 5),
            'difficulty' => $item[3] ?? 'medium',
            'difficulty_key' => $item[3] ?? 'medium',
            'source' => 'ai_generated',
            'source_label_key' => 'aiGeneratedExercise',
            'content_language' => $language,
        ])->all();
    }

    private function localizedExerciseQuestion($exercise, string $contentLanguage): string
    {
        if ($contentLanguage === 'ar' && $exercise->question_ar) {
            return $exercise->question_ar;
        }

        return $exercise->question ?: $exercise->question_ar ?: '';
    }

    private function difficultyKey(?string $difficulty): string
    {
        return match (mb_strtolower((string) $difficulty)) {
            'easy', 'facile' => 'easy',
            'hard', 'difficile' => 'hard',
            'adaptive', 'adaptatif' => 'adaptive',
            default => 'medium',
        };
    }

    private function lessonContentLanguage(Student $student, string $lessonId): string
    {
        $event = $this->plannerEventForLesson($student, $lessonId);
        $subject = (string) ($event?->subject?->name ?? $event?->learningSession?->subject ?? '');

        return app(LearningContentPolicy::class)->quizLanguage($subject);
    }

    private function plannerEventForLesson(Student $student, string $lessonId): ?PlannerEvent
    {
        return PlannerEvent::query()
            ->with(['subject', 'learningSession', 'course.subject'])
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->latest()
            ->first();
    }

    private function studentOwnsPlannerLesson(Student $student, string $lessonId): bool
    {
        return $this->plannerEventForLesson($student, $lessonId) !== null;
    }

    private function videoCompleted(Student $student, string $lessonId): bool
    {
        if ($this->isPresentationDemoAccount($student)) {
            return true;
        }

        return LessonProgress::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->whereNotNull('completed_at')
            ->exists();
    }

    private function storeHomeworkAttachment($file): array
    {
        $path = $file->store('planner-homework', 'private');
        $mime = $file->getMimeType() ?: $file->getClientMimeType();

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $file->getSize(),
        ];
    }

    private function homeworkScoreEstimate(string $extractedAnswer): ?int
    {
        if ($extractedAnswer === '') {
            return null;
        }

        $length = mb_strlen($extractedAnswer);

        return match (true) {
            $length >= 450 => 95,
            $length >= 220 => 88,
            $length >= 100 => 74,
            default => 55,
        };
    }

    private function homeworkFeedbackPayload(PlannerEvent $event, array $attachments, string $extractedAnswer, string $status, ?int $score): array
    {
        $hasText = $extractedAnswer !== '';
        $language = data_get($event->metadata, 'content_language', 'fr');

        if ($language === 'ar') {
            return [
                'pipeline' => ['photo_upload', 'ocr_extraction', 'answer_detection', 'comparison', 'feedback', 'score'],
                'summary' => $hasText
                    ? 'تم استلام إجابتك واستخراج نص قابل للمراجعة. سيتم استعماله لتحديد الأخطاء والخطوات الناقصة.'
                    : 'تم استلام الصور/الملف. التصحيح محفوظ في انتظار مزود OCR لقراءة الخط اليدوي بدقة.',
                'strengths' => $hasText ? ['محاولة واضحة ومرتبطة بالدرس'] : ['تم إرسال الواجب بنجاح'],
                'weaknesses' => $hasText ? ['تحتاج الإجابة إلى مقارنة مفصلة مع الحل النموذجي'] : ['قراءة الخط اليدوي تحتاج إلى مزود OCR'],
                'improvement_tips' => ['صوّر الورقة بإضاءة جيدة', 'اكتب الخطوات بوضوح', 'راجع درس «' . $event->title . '» قبل إعادة المحاولة'],
                'recommended_exercises' => ['أنجز 3 تمارين إضافية حول نفس الدرس'],
                'requires_ocr_provider' => ! $hasText,
                'score_percentage' => $score,
                'attachments' => $attachments,
                'status' => $status,
            ];
        }

        return [
            'pipeline' => ['photo_upload', 'ocr_extraction', 'answer_detection', 'comparison', 'feedback', 'score'],
            'summary' => $hasText
                ? 'Your answer text was received and is ready for detailed correction against the lesson solution.'
                : 'Your homework file was received. Correction is stored and waiting for a handwriting OCR provider.',
            'strengths' => $hasText ? ['Clear attempt linked to the lesson'] : ['Homework submitted successfully'],
            'weaknesses' => $hasText ? ['Needs detailed comparison with the expected solution'] : ['Handwriting extraction requires an OCR provider'],
            'improvement_tips' => ['Use good lighting for photos', 'Write each step clearly', "Review '{$event->title}' before the next attempt"],
            'recommended_exercises' => ['Complete 3 additional exercises from the same lesson'],
            'requires_ocr_provider' => ! $hasText,
            'score_percentage' => $score,
            'attachments' => $attachments,
            'status' => $status,
        ];
    }

    private function evaluateLessonExerciseAnswer(Student $student, PlannerEvent $event, string $exerciseId, string $answer, ?array $attachment, BluesMindService $ai, ?string $exerciseQuestion): array
    {
        $language = app(LearningContentPolicy::class)->exerciseLanguage($event->subject?->name ?? $event->learningSession?->subject ?? '');
        $teacherExercise = is_numeric($exerciseId)
            ? $event->course?->exercises()->whereKey((int) $exerciseId)->first()
            : null;

        if ($teacherExercise?->correct_answer) {
            return $this->teacherExerciseCorrection($teacherExercise, $answer, $language, $attachment, $ai);
        }

        return $this->openExerciseCorrection($event, $exerciseId, $answer, $language, $attachment, $ai, $exerciseQuestion);
    }

    private function teacherExerciseCorrection($exercise, string $answer, string $language, ?array $attachment, BluesMindService $ai): array
    {
        $expected = trim((string) $exercise->correct_answer);
        $question = $this->localizedExerciseQuestion($exercise, $language);
        $aiGrade = $this->mistralExerciseGrade($ai, $question, $answer, $expected, $language);
        $fallbackScore = $this->normalizeAnswer($answer) === $this->normalizeAnswer($expected)
            ? 100
            : $this->partialAnswerScore($answer, $expected);
        $score = $aiGrade['score_percentage'] ?? $fallbackScore;
        $isCorrect = (bool) ($aiGrade['is_correct'] ?? ($score >= 70));
        $fallbackExplanation = $language === 'ar'
            ? ($exercise->explanation_ar ?: $exercise->explanation)
            : ($exercise->explanation ?: $exercise->explanation_ar);

        return [
            'exercise_id' => (string) $exercise->id,
            'status' => 'corrected',
            'is_correct' => $isCorrect,
            'score_percentage' => $score,
            'expected_answer' => $expected,
            'student_answer' => $answer,
            'feedback' => $aiGrade['feedback'] ?? $this->exerciseFeedbackText($language, $isCorrect, $score),
            'explanation' => $aiGrade['explanation'] ?? $fallbackExplanation,
            'attachment' => $attachment,
            'graded_by' => $aiGrade ? 'mistral' : 'local_fallback',
        ];
    }

    private function openExerciseCorrection(PlannerEvent $event, string $exerciseId, string $answer, string $language, ?array $attachment, BluesMindService $ai, ?string $exerciseQuestion): array
    {
        $question = $exerciseQuestion ?: "Exercise from lesson: {$event->title}";
        $rubric = $this->rubricForOpenExercise($event, $language);
        $aiGrade = $this->mistralExerciseGrade($ai, $question, $answer, $rubric, $language);
        $score = $aiGrade['score_percentage'] ?? ($this->homeworkScoreEstimate($answer) ?? 0);
        $isCorrect = (bool) ($aiGrade['is_correct'] ?? ($score >= 70));

        return [
            'exercise_id' => $exerciseId,
            'status' => 'corrected',
            'is_correct' => $isCorrect,
            'score_percentage' => $score,
            'expected_answer' => $rubric,
            'student_answer' => $answer,
            'feedback' => $aiGrade['feedback'] ?? $this->exerciseFeedbackText($language, $isCorrect, $score),
            'explanation' => $aiGrade['explanation'] ?? ($language === 'ar'
                ? "قارنت جوابك مع هدف درس «{$event->title}». أضف خطوات أكثر وأمثلة إذا أردت تحسين النتيجة."
                : "Your answer was checked against the goal of '{$event->title}'. Add clearer steps and examples to improve the score."),
            'attachment' => $attachment,
            'graded_by' => $aiGrade ? 'mistral' : 'local_fallback',
        ];
    }

    private function mistralExerciseGrade(BluesMindService $ai, string $question, string $answer, ?string $expected, string $language): ?array
    {
        try {
            return $ai->gradeExerciseAnswer($question, $answer, $expected, $language);
        } catch (Throwable) {
            return null;
        }
    }

    private function rubricForOpenExercise(PlannerEvent $event, string $language): string
    {
        $title = $event->title;

        if ($language === 'ar') {
            return "يجب أن يجيب التلميذ عن سؤال الدرس «{$title}» بأفكار صحيحة ومترابطة، ويقبل الجواب إذا تضمن المعنى الأساسي حتى لو كانت الصياغة مختلفة.";
        }

        return "The student should answer the lesson question '{$title}' with correct connected ideas. Accept the answer if it contains the same core meaning, even with different wording.";
    }

    private function pendingOcrExerciseCorrection(PlannerEvent $event, array $attachment): array
    {
        $language = data_get($event->metadata, 'content_language', 'fr');

        return [
            'status' => 'pending_ocr_provider',
            'is_correct' => null,
            'score_percentage' => null,
            'feedback' => $language === 'ar'
                ? 'تم استلام صورتك/ملفك. يحتاج التصحيح إلى استخراج OCR أو كتابة الجواب في الخانة.'
                : 'Your scan/photo was received. Correction needs OCR extraction or a typed answer.',
            'attachment' => $attachment,
        ];
    }

    private function normalizeAnswer(string $answer): string
    {
        $answer = mb_strtolower(trim($answer));
        $answer = preg_replace('/[^\p{L}\p{N}\s.,-]+/u', '', $answer) ?? $answer;

        return trim(preg_replace('/\s+/u', ' ', $answer) ?? $answer);
    }

    private function partialAnswerScore(string $answer, string $expected): int
    {
        $answerTokens = collect(preg_split('/[^\p{L}\p{N}]+/u', $this->normalizeAnswer($answer)) ?: [])
            ->filter(fn (string $token) => mb_strlen($token) >= 3)
            ->unique();
        $expectedTokens = collect(preg_split('/[^\p{L}\p{N}]+/u', $this->normalizeAnswer($expected)) ?: [])
            ->filter(fn (string $token) => mb_strlen($token) >= 3)
            ->unique();

        if ($expectedTokens->isEmpty()) {
            return 0;
        }

        $matches = $expectedTokens->filter(fn (string $token) => $answerTokens->contains($token))->count();

        return (int) min(95, round(($matches / $expectedTokens->count()) * 100));
    }

    private function exerciseFeedbackText(string $language, bool $isCorrect, int $score): string
    {
        if ($language === 'ar') {
            if ($isCorrect) {
                return 'إجابة صحيحة. أحسنت، يمكنك الانتقال إلى السؤال التالي.';
            }

            return $score >= 50
                ? 'محاولة جيدة، لكن الجواب يحتاج إلى تصحيح بعض التفاصيل أو إضافة خطوات.'
                : 'الجواب غير كاف. راجع الدرس وحاول كتابة الخطوات بوضوح أكثر.';
        }

        if ($isCorrect) {
            return 'Correct answer. Good work, you can move to the next question.';
        }

        return $score >= 50
            ? 'Good attempt, but the answer needs a few corrections or clearer steps.'
            : 'The answer is not sufficient yet. Review the lesson and write the steps more clearly.';
    }

    private function studentContentLanguage(?Student $student): string
    {
        if (! $student) {
            return 'ar';
        }

        return method_exists($student, 'contentLanguage') ? $student->contentLanguage() : (($student->is_biof ?? false) ? 'fr' : 'ar');
    }

    private function plannerSessionPayload(Student $student, array $session, $progress): array
    {
        $lessonIds = array_values($session['lesson_ids'] ?? []);
        $learningSession = $this->learningSessionForPlannerPayload($student, $lessonIds[0] ?? null);
        $status = $learningSession?->status === 'completed'
            ? 'completed'
            : $this->aggregateSessionStatus($lessonIds, $progress);

                return [
                    'id' => $session['id'] ?? md5(($session['date'] ?? '') . ($session['slot'] ?? '') . ($session['subject'] ?? '')),
                    'date' => $session['date'] ?? now()->toDateString(),
                    'start' => $session['start'] ?? $this->slotBoundary($session['slot'] ?? '', 0),
                    'end' => $session['end'] ?? $this->slotBoundary($session['slot'] ?? '', 1),
                    'slot' => $session['slot'] ?? trim(($session['start'] ?? '') . '-' . ($session['end'] ?? ''), '-'),
                    'subject' => $session['subject'] ?? '',
            'subject_name' => $session['subject_name'] ?? $session['subject'] ?? '',
            'subject_en' => $session['subject_en'] ?? $session['subject'] ?? '',
            'subject_icon' => $session['subject_icon'] ?? null,
            'coefficient' => $session['coefficient'] ?? null,
                    'label' => $session['label'] ?? $session['subject'] ?? 'Session',
                    'lesson_ids' => $lessonIds,
            'learning_session_id' => $session['learning_session_id'] ?? $learningSession?->id,
            'chapter' => $session['chapter'] ?? $learningSession?->chapter,
            'session_number' => $session['session_number'] ?? $learningSession?->session_number,
                    'type' => $session['type'] ?? 'lesson',
            'is_day_off' => (bool) ($session['is_day_off'] ?? false),
            'timezone' => $session['timezone'] ?? 'Africa/Casablanca',
            'status' => $status,
            'minutes_studied' => $this->minutesStudiedForLessonIds($lessonIds, $progress),
            'exam_context' => $session['exam_context'] ?? data_get($session, 'metadata.exam_context'),
            'exam_weight' => $session['exam_weight'] ?? data_get($session, 'metadata.exam_weight'),
            'weakness_score' => $session['weakness_score'] ?? data_get($session, 'metadata.weakness_score'),
            'exam_date_proximity' => $session['exam_date_proximity'] ?? data_get($session, 'metadata.exam_date_proximity'),
            'unfinished_lessons' => $session['unfinished_lessons'] ?? data_get($session, 'metadata.unfinished_lessons'),
            'priority_score' => $session['priority_score'] ?? data_get($session, 'metadata.priority_score'),
            'xp_reward' => $session['xp_reward'] ?? data_get($session, 'metadata.xp_reward'),
            'next_lesson' => $session['next_lesson'] ?? data_get($session, 'metadata.next_lesson'),
            'progress_percent' => $session['progress_percent'] ?? data_get($session, 'metadata.progress_percent'),
        ];
    }

    private function learningSessionForPlannerPayload(Student $student, ?string $lessonId): ?StudentLearningSession
    {
        if (! $lessonId) {
            return null;
        }

        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->first();
    }

    private function minutesStudiedForLessonIds(array $lessonIds, $progress): int
    {
        return array_sum(array_map(fn ($lessonId) => (int) ($progress[$lessonId]?->minutes_studied ?? 0), $lessonIds));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function plannerSessionMatches(array $session, Carbon $from, Carbon $to, array $filters): bool
    {
        if (! Carbon::parse($session['date'])->betweenIncluded($from, $to)) {
            return false;
        }

        if (($filters['status'] ?? 'all') !== 'all' && $session['status'] !== $filters['status']) {
            return false;
        }

        if (($filters['type'] ?? 'all') !== 'all' && $session['type'] !== $filters['type']) {
            return false;
        }

        if (empty($filters['q'])) {
            return true;
        }

        $haystack = mb_strtolower(implode(' ', [
                    $session['subject'],
                    $session['label'],
                    $session['slot'],
                    implode(' ', $session['lesson_ids']),
        ]));

        return str_contains($haystack, mb_strtolower((string) $filters['q']));
    }

    private function studentOrFail(Request $request)
    {
        $student = $request->user()->student;

        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $student;
    }

    private function fallbackPlannerSessions(Student $student, Carbon $from, Carbon $to): array
    {
        $subjects = $this->studentSubjects($student);
        $sessions = [];
        $slots = [
            ['slot' => '8h00-10h00', 'type' => 'lesson'],
            ['slot' => '10h15-12h15', 'type' => 'lesson'],
            ['slot' => '14h00-15h00', 'type' => 'exam_prep'],
        ];
        $subjectIndex = 0;

        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $day = match ((int) $date->dayOfWeekIso) {
                1 => 'lundi',
                2 => 'mardi',
                3 => 'mercredi',
                4 => 'jeudi',
                5 => 'vendredi',
                default => null,
            };

            if (! $day) {
                continue;
            }

            foreach ($slots as $index => $slot) {
                $subject = $subjects[$subjectIndex % max(1, count($subjects))];
                $subjectIndex++;
                $plannerSubject = $this->plannerSubjectName($subject['en'] ?? $subject['name'] ?? '');

                $sessions[] = [
                    'id' => $date->toDateString() . '-' . $index,
                    'date' => $date->toDateString(),
                    'slot' => $slot['slot'],
                    'start' => $this->slotBoundary($slot['slot'], 0),
                    'end' => $this->slotBoundary($slot['slot'], 1),
                    'subject' => $plannerSubject,
                    'subject_name' => $subject['name'] ?? $plannerSubject,
                    'subject_en' => $subject['en'] ?? $plannerSubject,
                    'subject_icon' => $subject['icon'] ?? null,
                    'coefficient' => $subject['coeff'] ?? null,
                    'label' => ($subject['icon'] ?? '') . ' ' . ($subject['en'] ?? $plannerSubject),
                    'lesson_ids' => $this->lessonIdsForSubject($plannerSubject),
                    'type' => $slot['type'],
                ];
            }
        }

        return $sessions;
    }

    private function plannerTimetable(): array
    {
        return [
            'lundi' => [
                ['slot' => '8h00-10h00', 'subject' => 'SVT', 'label' => 'Sciences de la Vie', 'type' => 'lesson'],
                ['slot' => '10h15-12h15', 'subject' => 'Physique-Chimie', 'label' => 'Physique-Chimie', 'type' => 'lesson'],
                ['slot' => '14h00-15h00', 'subject' => 'Langue Arabe', 'label' => 'Langue Arabe', 'type' => 'lesson'],
                ['slot' => '15h00-16h00', 'subject' => 'Histoire-Géo', 'label' => 'Hist-Géo / Éd. Islam.', 'type' => 'school_exam'],
            ],
            'mardi' => [
                ['slot' => '8h00-10h00', 'subject' => 'Mathématiques', 'label' => 'Mathématiques', 'type' => 'lesson'],
                ['slot' => '10h15-12h15', 'subject' => 'Français', 'label' => 'Langue Française', 'type' => 'lesson'],
                ['slot' => '14h00-16h00', 'subject' => 'SVT', 'label' => 'TP SVT (Labo)', 'type' => 'exam_prep'],
            ],
            'mercredi' => [
                ['slot' => '8h00-10h00', 'subject' => 'Physique-Chimie', 'label' => 'Physique-Chimie', 'type' => 'lesson'],
                ['slot' => '10h15-12h15', 'subject' => 'Mathématiques', 'label' => 'Mathématiques', 'type' => 'lesson'],
                ['slot' => '14h00-15h00', 'subject' => 'Philosophie', 'label' => 'Philosophie', 'type' => 'lesson'],
                ['slot' => '15h00-16h00', 'subject' => 'Éducation Physique', 'label' => 'Éducation Physique', 'type' => 'school_exam'],
            ],
            'jeudi' => [
                ['slot' => '8h00-10h00', 'subject' => 'Langue Arabe', 'label' => 'Langue Arabe', 'type' => 'lesson'],
                ['slot' => '10h15-11h15', 'subject' => 'Physique-Chimie', 'label' => 'Physique-Chimie', 'type' => 'exam_prep'],
                ['slot' => '11h15-12h15', 'subject' => 'Philosophie', 'label' => 'Philosophie', 'type' => 'lesson'],
                ['slot' => '15h00-16h00', 'subject' => 'Mathématiques', 'label' => 'Mathématiques', 'type' => 'lesson'],
            ],
            'vendredi' => [
                ['slot' => '8h00-10h00', 'subject' => 'SVT', 'label' => 'Sciences de la Terre', 'type' => 'national_exam'],
                ['slot' => '10h15-12h15', 'subject' => 'Anglais', 'label' => 'Langue Anglaise', 'type' => 'lesson'],
            ],
        ];
    }

    private function studentSubjects(Student $student): array
    {
        $subjects = $student->selected_subjects;

        if (is_array($subjects) && count($subjects) > 0) {
            return array_values($subjects);
        }

        if ($student->bac_year === 1) {
            $regional = config('bac_subjects.tracks.regional.subjects', []);
            $trackSubjects = config('bac_subjects.tracks.' . ($student->track ?: 'sciences_physiques') . '.subjects', []);
            $seen = collect($regional)->pluck('en')->all();

            return array_values([
                ...$regional,
                ...collect($trackSubjects)
                    ->reject(fn (array $subject) => in_array($subject['en'] ?? null, $seen, true))
                    ->values()
                    ->all(),
            ]);
        }

        $track = $student->track ?: 'sciences_physiques';

        return config("bac_subjects.tracks.{$track}.subjects", config('bac_subjects.tracks.sciences_physiques.subjects'));
    }

    private function plannerSubjectName(string $subject): string
    {
        return match ($subject) {
            'Life & Earth Sciences' => 'SVT',
            'Physics & Chemistry' => 'Physique-Chimie',
            'Mathematics' => 'Mathématiques',
            'Arabic Language & Literature', 'Arabic Literature' => 'Langue Arabe',
            'French' => 'Français',
            'English' => 'Anglais',
            'Philosophy' => 'Philosophie',
            'History-Geography' => 'Histoire-Géo',
            'Economics & Management' => 'Économie',
            default => $subject,
        };
    }

    private function lessonIdsForSubject(string $subject): array
    {
        return match ($subject) {
            'SVT' => ['svt-1', 'svt-2'],
            'Physique-Chimie' => ['pc-1', 'pc-2'],
            'Mathématiques' => ['math-1'],
            default => [],
        };
    }

    private function slotBoundary(string $slot, int $index): string
    {
        $parts = explode('-', $slot);

        return trim($parts[$index] ?? '');
    }

    private function aggregateSessionStatus(array $lessonIds, $progress): string
    {
        if (empty($lessonIds)) {
            return 'not_started';
        }

        $statuses = collect($lessonIds)->map(fn ($lessonId) => $progress[$lessonId]?->status ?? 'not_started');

        if ($statuses->every(fn ($status) => $status === 'completed')) {
            return 'completed';
        }

        if ($statuses->contains('quiz_failed')) {
            return 'quiz_failed';
        }

        if ($statuses->contains(fn ($status) => in_array($status, ['in_progress', 'completed'], true))) {
            return 'in_progress';
        }

        return 'not_started';
    }

    private function learnerLevelForSubject(Student $student, string $subject): string
    {
        $subjectKey = $this->subjectLevelKey($subject);
        $rawLevel = (int) data_get($student->subject_levels, "levels.{$subjectKey}", data_get($student->subject_levels, $subjectKey, 3));

        return match (true) {
            $rawLevel <= 2 => 'beginner',
            $rawLevel >= 4 => 'advanced',
            default => 'intermediate',
        };
    }

    private function subjectLevelKey(string $subject): string
    {
        return match ($subject) {
            'SVT' => 'svt',
            'Physique-Chimie' => 'pc',
            'Mathématiques' => 'math',
            'Langue Arabe' => 'arabe',
            'Français' => 'francais',
            'Anglais' => 'anglais',
            'Philosophie' => 'philo',
            default => mb_strtolower($subject),
        };
    }

    private function quizIsUnlocked(Student $student, string $lessonId, string $subject): bool
    {
        if ($this->isPresentationDemoAccount($student)) {
            return true;
        }

        return LessonProgress::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->whereNotNull('quiz_unlocked_at')
            ->exists();
    }

    private function isPresentationDemoAccount(Student $student): bool
    {
        return (bool) $student->demo_account
            && in_array($student->user?->email, ['student1@dirassa.ma', 'student2@dirassa.ma'], true);
    }

    private function lessonProgress(Student $student, string $lessonId): ?LessonProgress
    {
        return LessonProgress::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->first();
    }

    private function requiredWatchSeconds(int $durationSeconds): int
    {
        return max(1, $durationSeconds - 2);
    }

    private function focusPercentage(int $durationSeconds, int $watchedSeconds, int $inactiveSeconds): int
    {
        if ($durationSeconds <= 0) {
            return 100;
        }

        return max(0, min(100, (int) round(((max(0, $watchedSeconds - $inactiveSeconds)) / $durationSeconds) * 100)));
    }

    private function videoProgressPayload(LessonProgress $progress): array
    {
        $duration = max(1, (int) $progress->duration_seconds);
        $watched = min($duration, (int) $progress->watched_seconds);

        return [
            'lesson_id' => $progress->lesson_id,
            'video_id' => $progress->video_id,
            'duration_seconds' => $duration,
            'watched_seconds' => $watched,
            'max_position_seconds' => $progress->max_position_seconds,
            'video_position_sec' => $progress->video_position_sec,
            'completion_percent' => min(100, (int) round(($watched / $duration) * 100)),
            'focus_percentage' => $progress->focus_percentage,
            'inactive_seconds' => $progress->inactive_seconds,
            'tab_switch_count' => $progress->tab_switch_count,
            'skip_attempts' => $progress->skip_attempts,
            'status' => $progress->status,
            'video_completed' => (bool) $progress->completed_at,
            'quiz_unlocked' => (bool) $progress->quiz_unlocked_at,
            'started_at' => $progress->started_at,
            'completed_at' => $progress->completed_at,
            'quiz_unlocked_at' => $progress->quiz_unlocked_at,
        ];
    }
}
