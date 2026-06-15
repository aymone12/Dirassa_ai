<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiTutorProgress;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Models\PlannerQuizAttempt;
use App\Models\Student;
use App\Models\StudentLearningSession;
use App\Models\Subject;
use App\Services\StudyScheduleGenerator;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SubjectLearningController extends Controller
{
    use ApiResponse;

    public function show(string $subject, Request $request, StudyScheduleGenerator $schedule): JsonResponse
    {
        $student = $request->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $normalized = $schedule->normalizeSubject($subject);

        if (! $normalized) {
            return $this->error('Matière introuvable.', 404);
        }

        $track = (int) $student->bac_year === 1 ? 'regional' : ($student->track ?: 'sciences_physiques');
        $isAllowed = collect($student->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []))
            ->contains(fn (array $item) => ($item['en'] ?? null) === $normalized['name']);

        if (! $isAllowed) {
            return $this->error('Cette matière n’est pas disponible pour ton profil Bac.', 403);
        }

        $schedule->generateWeek($student);
        $current = $this->currentSession($student, $normalized['name']);
        $previous = $this->previousSessions($student, $normalized['name']);

        return $this->success([
            'subject' => [
                'name' => $normalized['name'],
                'slug' => $normalized['slug'],
                'planner' => $normalized['planner'],
                'description' => $normalized['description'],
            ],
            'current_session' => $this->sessionPayload($current),
            'next_session' => $this->sessionPayload($this->nextSession($student, $normalized['name'], $current)),
            'previous_sessions' => $previous->map(fn (StudentLearningSession $session) => $this->sessionPayload($session))->values(),
            'progress_percent' => $this->progressPercent($student, $normalized['name']),
            'courses' => $this->coursesPayload($student, $normalized),
            'quiz_attempts' => $this->quizAttempts($student, $normalized['planner']),
            'tutor_progress' => $this->tutorProgress($student, $normalized['name']),
        ]);
    }

    private function currentSession(Student $student, string $subject): ?StudentLearningSession
    {
        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->where('status', '!=', 'completed')
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->first();
    }

    private function previousSessions(Student $student, string $subject)
    {
        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->where('status', 'completed')
            ->orderByDesc('completed_at')
            ->limit(5)
            ->get();
    }

    private function nextSession(Student $student, string $subject, ?StudentLearningSession $current): ?StudentLearningSession
    {
        if (! $current) {
            return null;
        }

        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->where('id', '!=', $current->id)
            ->where('status', '!=', 'completed')
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->first();
    }

    private function progressPercent(Student $student, string $subject): int
    {
        $sessions = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->get(['status']);
        $total = $sessions->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round(($sessions->where('status', 'completed')->count() / $total) * 100);
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    private function coursesPayload(Student $student, array $normalized)
    {
        $dbSubject = Subject::query()->where('slug', $normalized['slug'])->first();

        return Course::query()
            ->with(['subject', 'exercises'])
            ->when($dbSubject, fn ($query) => $query->where('subject_id', $dbSubject->id))
            ->where('is_published', true)
            ->limit(6)
            ->get()
            ->map(fn (Course $course) => $this->coursePayload($student, $course));
    }

    private function coursePayload(Student $student, Course $course): array
    {
        $progress = CourseProgress::query()
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->first();
        $video = $this->videoPayloadForCourse($course);

        return [
            ...$course->toArray(),
            ...$video,
            'progress_percent' => $progress?->progress_percent ?? 0,
            'is_completed' => (bool) $progress?->is_completed,
        ];
    }

    private function quizAttempts(Student $student, string $plannerSubject)
    {
        return PlannerQuizAttempt::query()
            ->where('student_id', $student->id)
            ->where('subject', $plannerSubject)
            ->latest('completed_at')
            ->limit(5)
            ->get();
    }

    private function tutorProgress(Student $student, string $subject): ?AiTutorProgress
    {
        return AiTutorProgress::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->first();
    }

    private function sessionPayload(?StudentLearningSession $session): ?array
    {
        if (! $session) {
            return null;
        }

        $videoId = $session->video_id ?: $this->approvedVideoIdForLearningSubject($session->subject);

        return [
            'id' => $session->id,
            'lesson_id' => $session->lesson_id,
            'subject' => $session->subject,
            'chapter' => $session->chapter,
            'session_number' => $session->session_number,
            'title' => $session->title,
            'type' => $session->type,
            'status' => $session->status,
            'scheduled_for' => $session->scheduled_for ? Carbon::parse($session->scheduled_for)->toDateString() : null,
            'scheduled_start' => $session->scheduled_start,
            'scheduled_end' => $session->scheduled_end,
            'video' => [
                'id' => $videoId,
                'title' => $session->video_title,
                'embed_url' => $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1" : null,
            ],
            'metadata' => $session->metadata ?? [],
        ];
    }

    private function videoPayloadForCourse(Course $course): array
    {
        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
        $videoId = $metadata['id'] ?? $this->videoIdFromUrl($course->youtube_link) ?? $this->approvedVideoIdForSubjectSlug($course->subject?->slug);

        return [
            'video_available' => (bool) $videoId,
            'embed_url' => $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1" : null,
            'thumbnail_url' => $videoId ? "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg" : null,
            'youtube_metadata' => array_merge($metadata, [
                'id' => $videoId,
                'embed_url' => $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1" : null,
            ]),
        ];
    }

    private function approvedVideoIdForLearningSubject(string $subject): ?string
    {
        $slug = config("learning_sessions.subjects.{$subject}.slug");

        return $this->approvedVideoIdForSubjectSlug($slug);
    }

    private function approvedVideoIdForSubjectSlug(?string $slug): ?string
    {
        return match ($slug) {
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

    private function videoIdFromUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        if (preg_match('/(?:embed\/|v=|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
