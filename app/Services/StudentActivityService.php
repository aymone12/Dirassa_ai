<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentActivityEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class StudentActivityService
{
    public function __construct(private readonly AnalyticsCacheService $cache)
    {
    }

    public function record(Student $student, string $eventType, ?Model $source = null, int $durationSeconds = 0, array $metadata = []): StudentActivityEvent
    {
        $event = StudentActivityEvent::create([
            'student_id' => $student->id,
            'event_type' => $eventType,
            'source_type' => $source ? $source::class : null,
            'source_id' => $source?->getKey(),
            'duration_seconds' => max(0, $durationSeconds),
            'activity_score' => $this->activityScore($eventType, $durationSeconds),
            'metadata' => $metadata,
            'occurred_at' => Carbon::now(),
        ]);

        $this->cache->invalidateStudent($student);

        return $event;
    }

    public function studySeconds(Student $student, ?Carbon $from = null): int
    {
        return (int) StudentActivityEvent::query()
            ->where('student_id', $student->id)
            ->when($from, fn ($query) => $query->where('occurred_at', '>=', $from))
            ->sum('duration_seconds');
    }

    public function streakDays(Student $student): int
    {
        $days = StudentActivityEvent::query()
            ->where('student_id', $student->id)
            ->selectRaw('DATE(occurred_at) as activity_day')
            ->groupBy('activity_day')
            ->orderByDesc('activity_day')
            ->pluck('activity_day')
            ->map(fn ($day) => Carbon::parse($day)->toDateString())
            ->all();

        $streak = 0;
        $cursor = Carbon::today();

        foreach ($days as $day) {
            if ($day === $cursor->toDateString()) {
                $streak++;
                $cursor->subDay();
                continue;
            }

            if ($streak === 0 && $day === Carbon::yesterday()->toDateString()) {
                $streak++;
                $cursor = Carbon::yesterday()->subDay();
                continue;
            }

            break;
        }

        return $streak;
    }

    private function activityScore(string $eventType, int $durationSeconds): int
    {
        $base = match ($eventType) {
            'exercise_submitted' => 12,
            'bac_exam_started' => 8,
            'bac_exam_submitted' => 35,
            'course_progressed' => 10,
            'homework_ai_asked' => 8,
            'document_uploaded' => 5,
            default => 2,
        };

        return $base + min(30, (int) floor($durationSeconds / 300));
    }
}
