<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Exam;
use App\Models\PlannerEvent;
use App\Models\Student;
use App\Models\StudentActivityEvent;
use App\Models\StudentLearningSession;
use App\Models\StudentNotification;
use App\Models\StudentPointEvent;
use App\Models\StudentResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
        private readonly YouTubeThumbnailService $thumbnailService,
        private readonly ExamAccessService $examAccess,
    )
    {
    }

    public function forStudent(Student $student): array
    {
        return Cache::remember("dashboard:v2:student:{$student->id}", now()->addSeconds(30), function () use ($student) {
            $allowedSlugs = $this->allowedSubjectSlugs($student);
            $completedCourses = $student->courseProgress()
                ->where('is_video_completed', true)
                ->whereHas('course.subject', fn ($query) => $query->whereIn('slug', $allowedSlugs))
                ->count();
            $totalCourses = Course::query()
                ->where('is_published', true)
                ->whereHas('subject', fn ($query) => $query->whereIn('slug', $allowedSlugs))
                ->count();
            $courseProgress = $totalCourses > 0 ? round(($completedCourses / $totalCourses) * 100) : 0;
            $studySeconds = (int) $student->activityEvents()->where('occurred_at', '>=', Carbon::now()->startOfMonth())->sum('duration_seconds');
            $todaySeconds = (int) $student->activityEvents()->where('occurred_at', '>=', Carbon::today())->sum('duration_seconds');
            $averageScore = $this->averageExerciseScore($student);
            $points = $student->points()->first();
            $totalPoints = (int) ($points?->total_points ?? 0);
            $level = max(1, intdiv($totalPoints, 100) + 1);
            $weeksUntilBac = (int) ($student->weeks_until_bac ?? 0);

            return [
                'loading' => false,
                'error' => null,
                'stats' => [
                    'globalScore' => $averageScore > 0 ? "{$averageScore} / 20" : '0 / 20',
                    'scoreTrend' => $this->weeklyScoreTrend($student),
                    'studyTime' => $this->formatDuration($studySeconds),
                    'todayStudy' => $this->formatDuration($todaySeconds) . " aujourd'hui",
                    'completedCourses' => "{$completedCourses} / {$totalCourses}",
                    'courseProgress' => $courseProgress,
                    'bacReadiness' => $student->fresh()->bac_readiness ?? 0,
                    'totalPoints' => $totalPoints,
                    'level' => $level,
                    'nextLevelPoints' => $level * 100,
                    'streakDays' => (int) ($points?->streak_days ?? 0),
                    'rankCity' => $points?->rank_city,
                    'weeksUntilBac' => $weeksUntilBac,
                ],
                'dailyMission' => $this->dailyMission($student, $todaySeconds),
                'coachRecommendation' => $this->coachRecommendation($student, $averageScore, $courseProgress, $weeksUntilBac),
                'currentCourses' => $this->currentCourses($student),
                'todayPlan' => $this->todayPlan($student),
                'subjectChart' => $this->subjectChart($student),
                'recentResults' => $this->recentResults($student),
                'topStudents' => collect($this->leaderboardService->getLeaderboard($student)['students'])->take(5)->values()->all(),
                'notifications' => $this->notifications($student),
                'exams' => $this->exams($student),
                'examProfile' => $this->examAccess->profile($student),
            ];
        });
    }

    private function currentCourses(Student $student): array
    {
        app(StudyScheduleGenerator::class)->ensureLearningQueue($student);

        $allowedSubjects = $this->allowedSubjectNames($student);
        $courses = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->whereIn('subject', $allowedSubjects)
            ->where('status', '!=', 'completed')
            ->orderByRaw("FIELD(status, 'available', 'in_progress', 'locked')")
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->limit(10)
            ->get()
            ->map(function (StudentLearningSession $session) {
                $subjectSlug = $this->subjectSlugForLearningSubject($session->subject);
                $videoId = $session->video_id ?: $this->approvedVideoIdForSubjectSlug($subjectSlug);

                return [
                    'id' => 'learning-' . $session->id,
                    'subject' => $this->subjectLabel($subjectSlug, $session->metadata['subject_name'] ?? $session->subject),
                    'chapter' => $session->chapter,
                    'title' => $session->title,
                    'thumbnail' => $videoId ? "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg" : null,
                    'progress' => $session->status === 'in_progress' ? 35 : 0,
                    'href' => route('subjects.show', ['subject' => $subjectSlug]),
                ];
            })
            ->values();

        $verifiedCourses = $courses->filter(fn (array $course) => ! empty($course['thumbnail']))->values();
        $courses = $verifiedCourses->isNotEmpty() ? $verifiedCourses->take(2) : $courses->take(2);

        if ($courses->isNotEmpty()) {
            return $courses->values()->all();
        }

        return Course::query()
            ->with('subject')
            ->where('is_published', true)
            ->whereHas('subject', fn ($query) => $query->whereIn('slug', $this->allowedSubjectSlugs($student)))
            ->limit(2)
            ->get()
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'subject' => $this->subjectLabel($course->subject?->slug, $course->subject?->name),
                'chapter' => $course->youtube_metadata['chapter'] ?? 'Chapitre essentiel',
                'title' => $course->title,
                'thumbnail' => $this->courseThumbnail($course),
                'progress' => 0,
                'href' => route('courses.show', $course->id),
            ])->values()->all();
    }

    private function dailyMission(Student $student, int $todaySeconds): array
    {
        if ($todaySeconds < 1800) {
            return [
                'title' => 'Mission du jour',
                'action' => 'Étudier 30 minutes',
                'description' => 'Lance une session focus dans le planificateur pour protéger ta série.',
                'href' => route('planner.index'),
                'reward' => '+25 XP',
            ];
        }

        return [
            'title' => 'Mission suivante',
            'action' => 'Valider une leçon avec quiz',
            'description' => 'Passe du temps étudié à une vraie preuve de compréhension.',
            'href' => route('courses.index'),
            'reward' => '+40 XP',
        ];
    }

    private function coachRecommendation(Student $student, float $averageScore, int $courseProgress, int $weeksUntilBac): array
    {
        if (($student->bac_readiness ?? 0) < 50) {
            return [
                'status' => 'At Risk',
                'title' => 'Concentre-toi sur tes matières BAC',
                'message' => 'Ta priorité est de suivre le planning, regarder les cours validés, puis faire des exercices faciles et moyens.',
            ];
        }

        if ($averageScore > 0 && $averageScore < 12) {
            return [
                'status' => 'Needs Improvement',
                'title' => 'Travaille les exercices corrigés',
                'message' => 'Tes résultats montrent que la méthode doit être renforcée. Fais une série d’exercices avec explication IA.',
            ];
        }

        if ($courseProgress >= 70 || ($weeksUntilBac > 0 && $weeksUntilBac <= 8)) {
            return [
                'status' => 'Exam Mode',
                'title' => 'Passe aux examens nationaux',
                'message' => 'Tu es prêt à augmenter la difficulté avec des PDF BAC, simulations chronométrées et corrections détaillées.',
            ];
        }

        return [
            'status' => 'Ready',
            'title' => 'Continue ton parcours BAC',
            'message' => 'Ta prochaine meilleure action est de suivre le planning, terminer une leçon, valider le quiz, puis résoudre 3 exercices.',
        ];
    }

    private function todayPlan(Student $student): array
    {
        app(StudyScheduleGenerator::class)->generateWeek($student, Carbon::now()->startOfWeek());

        $sessions = PlannerEvent::query()
            ->with(['subject', 'learningSession'])
            ->where('student_id', $student->id)
            ->whereDate('start_time', Carbon::today()->toDateString())
            ->orderBy('start_time')
            ->get()
            ->map(fn (PlannerEvent $event) => [
                'slot' => $event->event_type === 'exercises' ? 'Exercices' : ($event->event_type === 'quiz' ? 'Quiz' : 'Révision'),
                'emoji' => $event->event_type === 'quiz' ? '🧠' : ($event->event_type === 'exercises' ? '✍️' : '📘'),
                'time' => $event->start_time->format('H:i') . ' - ' . $event->end_time->format('H:i'),
                'subject' => $event->subject?->name ?? $event->learningSession?->subject ?? 'Matière BAC',
                'duration' => $event->start_time->diffInMinutes($event->end_time) . ' min',
                'done' => $event->status === 'completed',
            ])->values();

        $firstSubject = $this->studentSubjects($student)[0]['name'] ?? 'Matière BAC';
        $fallback = collect([
            [
                'slot' => 'Session focus',
                'emoji' => '📘',
                'time' => 'Aujourd’hui',
                'subject' => $firstSubject,
                'duration' => '30 min',
                'done' => false,
            ],
            [
                'slot' => 'Quiz rapide',
                'emoji' => '🧠',
                'time' => 'Après la vidéo',
                'subject' => 'Exercices BAC',
                'duration' => '10 min',
                'done' => false,
            ],
        ]);

        if ($sessions->isEmpty()) {
            $sessions = $fallback;
        }

        return [
            'total' => $this->formatDuration((int) $sessions->sum(fn ($session) => $this->durationToSeconds($session['duration']))),
            'sessions' => $sessions->values(),
        ];
    }

    private function subjectChart(Student $student): array
    {
        $allowedSlugs = $this->allowedSubjectSlugs($student);
        $rows = StudentResult::query()
            ->join('exercises', 'student_results.exercise_id', '=', 'exercises.id')
            ->join('courses', 'exercises.course_id', '=', 'courses.id')
            ->join('subjects', 'courses.subject_id', '=', 'subjects.id')
            ->where('student_results.student_id', $student->id)
            ->whereIn('subjects.slug', $allowedSlugs)
            ->selectRaw('subjects.slug, subjects.name, COUNT(*) as value')
            ->groupBy('subjects.slug', 'subjects.name')
            ->get()
            ->map(fn ($row) => [
                'subject' => $this->subjectLabel($row->slug, $row->name),
                'value' => (int) $row->value,
            ]);

        return ['total' => $rows->sum('value'), 'data' => $rows->values()];
    }

    private function recentResults(Student $student): array
    {
        return $student->results()
            ->with('exercise.course.subject')
            ->latest('completed_at')
            ->limit(4)
            ->get()
            ->map(fn ($result) => [
                'id' => $result->id,
                'subject' => $this->subjectLabel($result->exercise?->course?->subject?->slug, $result->exercise?->course?->subject?->name),
                'exercise' => str($result->exercise?->question ?? 'Exercice')->limit(42)->toString(),
                'score' => round(($result->points_earned / max(1, $result->exercise?->points ?? 1)) * 20, 1),
                'date' => $result->completed_at?->format('d/m/Y') ?? '',
            ])->values()->all();
    }

    private function notifications(Student $student): array
    {
        $notifications = StudentNotification::query()
            ->where('student_id', $student->id)
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (StudentNotification $notification) => [
                'id' => $notification->id,
                'icon' => $notification->icon === 'sparkles' ? '✨' : '🎯',
                'title' => $notification->title,
                'message' => $notification->body,
                'time' => $notification->created_at?->diffForHumans() ?? '',
            ])
            ->values()
            ->all();

        if (! empty($notifications)) {
            return $notifications;
        }

        return [
            [
                'id' => 'mission',
                'icon' => '🎯',
                'title' => 'Mission prête',
                'message' => 'Commence une session focus dans le planificateur pour gagner tes premiers XP.',
                'time' => 'Maintenant',
            ],
            [
                'id' => 'coach',
                'icon' => '🤖',
                'title' => 'Coach IA',
                'message' => 'Ta prochaine meilleure action: vidéo, résumé, quiz puis exercices.',
                'time' => 'Aujourd’hui',
            ],
        ];
    }

    private function exams(Student $student): array
    {
        $query = Exam::query()
            ->with('subject');
        $this->examAccess->applyExamScope($query, $student);

        return $query
            ->orderByDesc('exam_year')
            ->limit(2)
            ->get()
            ->map(fn (Exam $exam) => [
                'id' => $exam->id,
                'subject' => $this->subjectLabel($exam->subject?->slug, $exam->subject?->name),
                'title' => $exam->title,
                'year' => $exam->exam_year,
                'session' => $exam->session === 'rattrapage' ? 'Session rattrapage' : 'Session normale',
                'examType' => $exam->exam_type,
                'academicLevel' => $exam->academic_level,
                'downloadUrl' => $exam->pdf_url ?: null,
            ])->values()->all();
    }

    private function averageExerciseScore(Student $student): float
    {
        $results = $student->results()->with('exercise')->get();

        return round((float) $results->avg(fn ($result) => ($result->points_earned / max(1, $result->exercise?->points ?? 1)) * 20), 1);
    }

    private function weeklyScoreTrend(Student $student): string
    {
        $current = $this->averageScoreBetween($student, Carbon::now()->startOfWeek(), Carbon::now());
        $previous = $this->averageScoreBetween($student, Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek());
        $trend = round($current - $previous, 1);

        return ($trend >= 0 ? '+' : '') . $trend . ' cette semaine';
    }

    private function averageScoreBetween(Student $student, Carbon $from, Carbon $to): float
    {
        return (float) $student->results()
            ->with('exercise')
            ->whereBetween('completed_at', [$from, $to])
            ->get()
            ->avg(fn ($result) => ($result->points_earned / max(1, $result->exercise?->points ?? 1)) * 20);
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return $hours > 0 ? "{$hours}h {$minutes}min" : "{$minutes}min";
    }

    private function durationToSeconds(string $duration): int
    {
        preg_match('/(\d+)/', $duration, $matches);

        return ((int) ($matches[1] ?? 0)) * 60;
    }

    private function subjectLabel(?string $slug, ?string $name = null): string
    {
        return match ($slug) {
            'svt' => 'SVT',
            'pc' => 'PC',
            'math' => 'Math',
            'francais' => 'Français',
            'arabe' => 'Arabe',
            'anglais' => 'Anglais',
            'philo' => 'Philo',
            'islamic' => 'Éducation Islamique',
            'histoire-geographie' => 'Histoire-Géographie',
            default => $name ?: 'Autre',
        };
    }

    private function subjectSlugForLearningSubject(string $subject): string
    {
        return (string) config("learning_sessions.subjects.{$subject}.slug", str($subject)->slug()->toString());
    }

    /**
     * @return array<int, string>
     */
    private function allowedSubjectSlugs(Student $student): array
    {
        return collect($this->studentSubjects($student))
            ->map(fn (array $subject) => config('learning_sessions.subjects.' . ($subject['en'] ?? '') . '.slug'))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function allowedSubjectNames(Student $student): array
    {
        return collect($this->studentSubjects($student))
            ->pluck('en')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function studentSubjects(Student $student): array
    {
        $track = (int) $student->bac_year === 1 ? 'regional' : ($student->track ?: 'sciences_physiques');

        return $student->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []);
    }

    private function courseThumbnail(Course $course): ?string
    {
        $videoId = $course->youtube_metadata['id'] ?? $this->approvedVideoIdForSubjectSlug($course->subject?->slug);

        return $this->thumbnailService->normalize(
            $course->thumbnail_url,
            $videoId,
            $course->youtube_link,
        );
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

    private function labelForEvent(string $eventType): string
    {
        return match ($eventType) {
            'exercise_submitted' => 'Exercice terminé avec succès.',
            'bac_exam_submitted' => 'Simulation Bac terminée.',
            'course_completed' => 'Cours terminé.',
            default => 'Activité enregistrée.',
        };
    }
}
