<?php

namespace App\Jobs;

use App\Models\ExamAttempt;
use App\Models\ExamCompetencyScore;
use App\Models\StudentCompetencyMastery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncExamCompetencyToMastery implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $attemptId)
    {
    }

    public function handle(): void
    {
        $attempt = ExamAttempt::with('mockExam.subject', 'competencyScores')->findOrFail($this->attemptId);

        $attempt->competencyScores->each(function (ExamCompetencyScore $score) use ($attempt) {
            $latestScore = round(((float) $score->score / max(1, (float) $score->max_score)) * 100, 2);
            $existing = StudentCompetencyMastery::where('student_id', $attempt->student_id)
                ->where('competency', $score->competency)
                ->first();
            $attempts = ($existing?->attempts_count ?? 0) + 1;
            $mastery = $existing
                ? round((($existing->mastery_score * ($attempts - 1)) + $latestScore) / $attempts)
                : round($latestScore);

            StudentCompetencyMastery::updateOrCreate(
                ['student_id' => $attempt->student_id, 'competency' => $score->competency],
                [
                    'subject_id' => $attempt->mockExam->subject_id,
                    'mastery_score' => min(100, max(0, $mastery)),
                    'latest_score' => $latestScore,
                    'attempts_count' => $attempts,
                    'last_activity_at' => now(),
                    'metadata' => ['last_exam_attempt_id' => $attempt->id],
                ],
            );
        });
    }
}
