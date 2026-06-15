<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentReadinessSnapshot;
use Illuminate\Support\Carbon;

class ReadinessService
{
    public function __construct(private readonly AnalyticsCacheService $cache)
    {
    }

    public function recalculate(Student $student): StudentReadinessSnapshot
    {
        $exerciseComponent = $this->exerciseComponent($student);
        $examComponent = (float) ($student->examAttempts()->whereNotNull('score_out_of_20')->avg('score_out_of_20') ?? 0) * 5;
        $masteryComponent = (float) ($student->topicMastery()->avg('mastery_score') ?? 0);
        $activityComponent = $this->activityComponent($student);
        $courseComponent = (float) ($student->courseProgress()->avg('progress_percent') ?? 0);

        $readiness = (int) round(
            ($exerciseComponent * 0.25)
            + ($examComponent * 0.30)
            + ($masteryComponent * 0.20)
            + ($activityComponent * 0.15)
            + ($courseComponent * 0.10)
        );

        $snapshot = StudentReadinessSnapshot::create([
            'student_id' => $student->id,
            'readiness_score' => min(100, max(0, $readiness)),
            'exercise_component' => $exerciseComponent,
            'exam_component' => $examComponent,
            'mastery_component' => $masteryComponent,
            'activity_component' => $activityComponent,
            'course_component' => $courseComponent,
            'metadata' => ['calculated_from' => 'production_metrics'],
            'calculated_at' => now(),
        ]);

        $student->update(['bac_readiness' => $snapshot->readiness_score]);
        $this->cache->invalidateStudent($student);

        return $snapshot;
    }

    private function exerciseComponent(Student $student): float
    {
        $results = $student->results()->with('exercise')->get();

        if ($results->isEmpty()) {
            return 0;
        }

        return (float) $results->avg(fn ($result) => $result->exercise
            ? min(100, ($result->points_earned / max(1, $result->exercise->points)) * 100)
            : 0);
    }

    private function activityComponent(Student $student): float
    {
        $activeDays = $student->activityEvents()
            ->where('occurred_at', '>=', Carbon::now()->subDays(14))
            ->selectRaw('DATE(occurred_at) as day')
            ->groupBy('day')
            ->get()
            ->count();

        return min(100, ($activeDays / 14) * 100);
    }
}
