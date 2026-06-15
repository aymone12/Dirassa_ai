<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentPoint;
use App\Models\StudentPointEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class StudentPointsService
{
    public function __construct(private readonly AnalyticsCacheService $cache)
    {
    }

    public function award(Student $student, string $eventType, int $points, ?Model $source = null, array $metadata = []): ?StudentPointEvent
    {
        if ($points === 0) {
            return null;
        }

        $event = StudentPointEvent::firstOrCreate(
            [
                'student_id' => $student->id,
                'source_type' => $source ? $source::class : null,
                'source_id' => $source?->getKey(),
                'event_type' => $eventType,
            ],
            [
                'points' => $points,
                'metadata' => $metadata,
                'occurred_at' => Carbon::now(),
            ],
        );

        $this->syncAggregate($student);
        $this->cache->invalidateStudent($student);

        return $event;
    }

    public function syncAggregate(Student $student): StudentPoint
    {
        $now = Carbon::now();
        $total = StudentPointEvent::where('student_id', $student->id)->sum('points');
        $weekly = StudentPointEvent::where('student_id', $student->id)->where('occurred_at', '>=', $now->copy()->startOfWeek())->sum('points');
        $monthly = StudentPointEvent::where('student_id', $student->id)->where('occurred_at', '>=', $now->copy()->startOfMonth())->sum('points');
        $activityDates = StudentPointEvent::where('student_id', $student->id)
            ->selectRaw('DATE(occurred_at) as activity_date')
            ->distinct()
            ->orderByDesc('activity_date')
            ->pluck('activity_date');
        $streak = $this->currentStreak($activityDates, $now);
        $this->ensureStreakReward($student, $streak);
        $total = StudentPointEvent::where('student_id', $student->id)->sum('points');
        $weekly = StudentPointEvent::where('student_id', $student->id)->where('occurred_at', '>=', $now->copy()->startOfWeek())->sum('points');
        $monthly = StudentPointEvent::where('student_id', $student->id)->where('occurred_at', '>=', $now->copy()->startOfMonth())->sum('points');

        $payload = [
            'total_points' => $total,
            'weekly_points' => $weekly,
            'monthly_points' => $monthly,
            'streak_days' => $streak,
            'longest_streak' => max($streak, StudentPoint::where('student_id', $student->id)->value('longest_streak') ?? 0),
            'last_activity_date' => $now->toDateString(),
            'badge_data' => $this->badgesFor($student, $total, $streak),
        ];

        if (Schema::hasColumn('student_points', 'coins')) {
            $payload['coins'] = (int) floor($total / 10);
        }

        $aggregate = StudentPoint::updateOrCreate(
            ['student_id' => $student->id],
            $payload,
        );

        $this->cache->invalidateStudent($student);

        return $aggregate;
    }

    public function pointsForExercise(float $scoreOutOf20, int $timeSpentSeconds = 0): int
    {
        return (int) max(1, round($scoreOutOf20 * 4) + min(10, floor($timeSpentSeconds / 120)));
    }

    public function pointsForExam(float $scoreOutOf20, int $timeSpentSeconds = 0): int
    {
        return (int) max(10, round($scoreOutOf20 * 20) + min(50, floor($timeSpentSeconds / 600)));
    }

    private function ensureStreakReward(Student $student, int $streak): void
    {
        if ($streak < 7) {
            return;
        }

        StudentPointEvent::firstOrCreate(
            [
                'student_id' => $student->id,
                'source_type' => null,
                'source_id' => null,
                'event_type' => 'seven_day_streak',
            ],
            [
                'points' => 300,
                'metadata' => [
                    'message' => 'Série de 7 jours.',
                    'badge' => 'perfect_week',
                ],
                'occurred_at' => Carbon::now(),
            ],
        );
    }

    private function badgesFor(Student $student, int $total, int $streak): array
    {
        $events = StudentPointEvent::query()
            ->where('student_id', $student->id)
            ->get(['event_type', 'metadata']);
        $subjects = $events
            ->pluck('metadata.subject')
            ->filter()
            ->map(fn ($subject) => mb_strtolower((string) $subject))
            ->values();
        $badges = [];

        if ($streak >= 7) {
            $badges[] = 'perfect_week';
        }

        if ($total >= 1000) {
            $badges[] = 'top_bac_student';
        }

        if ($subjects->contains(fn ($subject) => str_contains($subject, 'math'))) {
            $badges[] = 'math_champion';
        }

        if ($subjects->contains(fn ($subject) => str_contains($subject, 'arab') || str_contains($subject, 'arabe'))) {
            $badges[] = 'arabic_master';
        }

        if ($subjects->contains(fn ($subject) => str_contains($subject, 'svt') || str_contains($subject, 'physics') || str_contains($subject, 'physique'))) {
            $badges[] = 'science_expert';
        }

        if ($events->contains(fn ($event) => in_array($event->event_type, ['homework_high_score', 'planner_quiz_completed'], true) && (int) data_get($event->metadata, 'score_percentage', data_get($event->metadata, 'score_pct', 0)) >= 90)) {
            $badges[] = 'quiz_genius';
        }

        return array_values(array_unique($badges));
    }

    private function currentStreak($activityDates, Carbon $now): int
    {
        $expected = $now->toDateString();
        $streak = 0;

        foreach ($activityDates as $date) {
            if ((string) $date !== $expected) {
                if ($streak === 0 && (string) $date === $now->copy()->subDay()->toDateString()) {
                    $expected = (string) $date;
                } else {
                    break;
                }
            }

            $streak++;
            $expected = Carbon::parse($expected)->subDay()->toDateString();
        }

        return $streak;
    }
}
