<?php

namespace App\Jobs;

use App\Models\Student;
use App\Services\StudentActivityService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RollupDailyActivity implements ShouldQueue
{
    use Queueable;

    public function __construct(public ?int $studentId = null)
    {
    }

    public function handle(StudentActivityService $activityService): void
    {
        Student::query()
            ->when($this->studentId, fn ($query) => $query->where('id', $this->studentId))
            ->with('points')
            ->chunkById(100, function ($students) use ($activityService) {
                foreach ($students as $student) {
                    $streak = $activityService->streakDays($student);
                    $student->points()->updateOrCreate(
                        ['student_id' => $student->id],
                        [
                            'streak_days' => $streak,
                            'longest_streak' => max($streak, $student->points?->longest_streak ?? 0),
                            'last_activity_date' => now()->toDateString(),
                        ],
                    );
                }
            });
    }
}
