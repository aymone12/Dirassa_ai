<?php

namespace App\Services;

use App\Models\ParentStudyGoal;
use App\Models\Student;
use App\Models\StudentActivityEvent;
use App\Models\StudentResult;
use App\Models\StudySession;
use App\Models\User;
use Illuminate\Support\Carbon;

class ParentDashboardService
{
    public function dashboardFor(User $parent, ?int $studentId = null): array
    {
        $students = $parent->parentStudents()
            ->with(['points', 'readinessSnapshots'])
            ->orderByPivot('is_primary', 'desc')
            ->orderBy('full_name')
            ->get();

        $selected = $studentId
            ? $students->firstWhere('id', $studentId)
            : $students->first();

        if (! $selected) {
            return [
                'children' => [],
                'selectedStudent' => null,
                'metrics' => null,
                'goals' => null,
                'empty' => true,
            ];
        }

        return [
            'children' => $students->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->full_name,
                'city' => $student->city,
                'level' => $student->level,
                'bacReadiness' => $student->bac_readiness ?? 0,
            ])->values()->all(),
            'selectedStudent' => [
                'id' => $selected->id,
                'name' => $selected->full_name,
                'school' => $selected->school,
                'city' => $selected->city,
                'level' => $selected->level,
            ],
            'metrics' => $this->metricsFor($selected),
            'goals' => $this->goalFor($parent, $selected),
            'empty' => false,
        ];
    }

    public function updateGoals(User $parent, Student $student, array $data): ParentStudyGoal
    {
        $this->ensureLinked($parent, $student);

        return ParentStudyGoal::updateOrCreate(
            ['parent_user_id' => $parent->id, 'student_id' => $student->id],
            [
                'weekly_study_minutes' => $data['weekly_study_minutes'],
                'minimum_average_score' => $data['minimum_average_score'],
                'weekly_exercises_target' => $data['weekly_exercises_target'],
                'alert_on_inactivity' => $data['alert_on_inactivity'] ?? true,
                'subject_targets' => $data['subject_targets'] ?? null,
                'active_from' => now(),
            ],
        );
    }

    public function ensureLinked(User $parent, Student $student): void
    {
        abort_unless(
            $parent->parentStudents()->where('students.id', $student->id)->exists(),
            403,
            'Cet élève n’est pas lié à ce compte parent.',
        );
    }

    public function metricsFor(Student $student): array
    {
        $weekStart = Carbon::now()->startOfWeek();
        $previousWeekStart = Carbon::now()->subWeek()->startOfWeek();
        $previousWeekEnd = Carbon::now()->subWeek()->endOfWeek();
        $weeklyStudySeconds = $this->studySeconds($student, $weekStart, Carbon::now());
        $previousStudySeconds = $this->studySeconds($student, $previousWeekStart, $previousWeekEnd);
        $lastActivity = StudentActivityEvent::where('student_id', $student->id)->max('occurred_at');
        $lastActivityAt = $lastActivity ? Carbon::parse($lastActivity) : null;

        return [
            'weeklyStudyTime' => $this->formatDuration($weeklyStudySeconds),
            'weeklyStudyMinutes' => intdiv($weeklyStudySeconds, 60),
            'studyTrendMinutes' => intdiv($weeklyStudySeconds - $previousStudySeconds, 60),
            'averageScore' => $this->averageScore($student),
            'readiness' => $student->bac_readiness ?? 0,
            'lastActivityAt' => $lastActivityAt?->toIso8601String(),
            'inactive48h' => ! $lastActivityAt || $lastActivityAt->lt(now()->subHours(48)),
            'subjectScores' => $this->subjectScores($student),
            'weeklyProgress' => $this->weeklyProgress($student),
            'missedSessions' => $this->missedSessions($student),
            'recentActivity' => $this->recentActivity($student),
        ];
    }

    private function goalFor(User $parent, Student $student): array
    {
        $goal = ParentStudyGoal::firstOrCreate(
            ['parent_user_id' => $parent->id, 'student_id' => $student->id],
            [
                'weekly_study_minutes' => 300,
                'minimum_average_score' => 12,
                'weekly_exercises_target' => 20,
                'alert_on_inactivity' => true,
                'active_from' => now(),
            ],
        );

        return $goal->only([
            'id',
            'weekly_study_minutes',
            'minimum_average_score',
            'weekly_exercises_target',
            'alert_on_inactivity',
            'subject_targets',
        ]);
    }

    private function subjectScores(Student $student): array
    {
        return StudentResult::query()
            ->join('exercises', 'student_results.exercise_id', '=', 'exercises.id')
            ->join('courses', 'exercises.course_id', '=', 'courses.id')
            ->join('subjects', 'courses.subject_id', '=', 'subjects.id')
            ->where('student_results.student_id', $student->id)
            ->selectRaw('subjects.slug, subjects.name, AVG((student_results.points_earned / CASE WHEN exercises.points > 0 THEN exercises.points ELSE 1 END) * 20) as average_score, COUNT(*) as attempts')
            ->groupBy('subjects.slug', 'subjects.name')
            ->orderBy('subjects.name')
            ->get()
            ->map(fn ($row) => [
                'subject' => $this->subjectLabel($row->slug, $row->name),
                'averageScore' => round((float) $row->average_score, 1),
                'attempts' => (int) $row->attempts,
            ])->values()->all();
    }

    private function weeklyProgress(Student $student): array
    {
        $start = Carbon::now()->startOfWeek();

        return collect(range(0, 6))->map(function (int $offset) use ($student, $start) {
            $day = $start->copy()->addDays($offset);
            $seconds = $this->studySeconds($student, $day->copy()->startOfDay(), $day->copy()->endOfDay());
            $exercises = StudentResult::where('student_id', $student->id)
                ->whereBetween('completed_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
                ->count();

            return [
                'date' => $day->toDateString(),
                'label' => $day->translatedFormat('D'),
                'studyMinutes' => intdiv($seconds, 60),
                'exercises' => $exercises,
            ];
        })->all();
    }

    private function missedSessions(Student $student): array
    {
        return StudySession::query()
            ->where('student_id', $student->id)
            ->where(function ($query) {
                $query->where('status', 'missed')
                    ->orWhere(fn ($nested) => $nested->where('status', 'planned')->where('scheduled_end_at', '<', now()));
            })
            ->latest('scheduled_start_at')
            ->limit(5)
            ->get()
            ->map(fn (StudySession $session) => [
                'id' => $session->id,
                'subject' => $session->subject ?? 'Session',
                'topic' => $session->topic,
                'slot' => $session->slot,
                'scheduledAt' => $session->scheduled_start_at?->format('d/m/Y H:i'),
            ])->values()->all();
    }

    private function recentActivity(Student $student): array
    {
        return StudentActivityEvent::where('student_id', $student->id)
            ->latest('occurred_at')
            ->limit(5)
            ->get()
            ->map(fn (StudentActivityEvent $event) => [
                'id' => $event->id,
                'type' => $event->event_type,
                'label' => $this->eventLabel($event->event_type),
                'duration' => $this->formatDuration($event->duration_seconds),
                'time' => $event->occurred_at?->diffForHumans(),
            ])->values()->all();
    }

    private function studySeconds(Student $student, Carbon $from, Carbon $to): int
    {
        return (int) StudentActivityEvent::where('student_id', $student->id)
            ->whereBetween('occurred_at', [$from, $to])
            ->sum('duration_seconds');
    }

    private function averageScore(Student $student): float
    {
        $results = $student->results()->with('exercise')->get();

        return round((float) $results->avg(fn ($result) => ($result->points_earned / max(1, $result->exercise?->points ?? 1)) * 20), 1);
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return $hours > 0 ? "{$hours}h {$minutes}min" : "{$minutes}min";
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
            default => $name ?: 'Autre',
        };
    }

    private function eventLabel(string $eventType): string
    {
        return match ($eventType) {
            'exercise_submitted' => 'Exercice terminé',
            'bac_exam_started' => 'Simulation Bac démarrée',
            'bac_exam_submitted' => 'Simulation Bac soumise',
            'course_progressed' => 'Cours regardé',
            'homework_ai_asked' => 'Question IA posée',
            'document_uploaded' => 'Document ajouté',
            default => 'Activité',
        };
    }
}
