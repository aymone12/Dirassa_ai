<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptAnswer;
use App\Models\ExamCompetencyScore;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Student;
use App\Models\StudentCompetencyMastery;
use Illuminate\Support\Facades\DB;

class ExamSimulatorService
{
    public function __construct(
        private readonly ExamGradingService $gradingService,
        private readonly ExamReportPdfService $reportPdfService,
        private readonly StudentActivityService $activityService,
        private readonly StudentPointsService $pointsService,
        private readonly ReadinessService $readinessService,
    ) {
    }

    public function startAttempt(Student $student, MockExam $mockExam): ExamAttempt
    {
        $existing = ExamAttempt::query()
            ->where('student_id', $student->id)
            ->where('mock_exam_id', $mockExam->id)
            ->where('status', 'in_progress')
            ->where('expires_at', '>', now())
            ->first();

        if ($existing) {
            return $existing->load('mockExam.parts.questions', 'answers');
        }

        $nextAttemptNumber = (int) ExamAttempt::query()
            ->where('student_id', $student->id)
            ->where('mock_exam_id', $mockExam->id)
            ->max('attempt_number') + 1;

        $attempt = ExamAttempt::create([
            'student_id' => $student->id,
            'mock_exam_id' => $mockExam->id,
            'attempt_number' => $nextAttemptNumber,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => now()->addSeconds($mockExam->duration_seconds),
        ]);

        $this->activityService->record($student, 'bac_exam_started', $attempt, 0, [
            'mock_exam_id' => $mockExam->id,
            'subject' => $mockExam->subject?->slug,
        ]);

        return $attempt->load('mockExam.parts.questions', 'answers');
    }

    public function saveAnswer(ExamAttempt $attempt, MockExamQuestion $question, string $answer, int $timeSpentSeconds): ExamAttemptAnswer
    {
        $this->ensureAttemptIsActive($attempt);

        return ExamAttemptAnswer::updateOrCreate(
            [
                'exam_attempt_id' => $attempt->id,
                'mock_exam_question_id' => $question->id,
            ],
            [
                'answer_text' => $answer,
                'time_spent_seconds' => max(0, $timeSpentSeconds),
                'needs_manual_review' => ! $question->auto_gradable,
            ],
        );
    }

    public function submitAttempt(ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($attempt) {
            if ($attempt->status !== 'in_progress') {
                return $attempt->fresh(['answers.question.part', 'competencyScores', 'mockExam.subject']);
            }

            if ($attempt->expires_at && $attempt->expires_at->isPast()) {
                $attempt->status = 'expired';
            }

            $graded = $this->gradingService->gradeAttempt($attempt);
            $path = $this->reportPdfService->generate($graded);
            $graded->update(['report_pdf_path' => $path]);
            $graded = $graded->fresh(['answers.question.part', 'competencyScores', 'mockExam.subject', 'student']);

            $this->activityService->record($graded->student, 'bac_exam_submitted', $graded, $graded->time_spent_seconds ?? 0, [
                'mock_exam_id' => $graded->mock_exam_id,
                'subject' => $graded->mockExam->subject?->slug,
                'score_out_of_20' => $graded->score_out_of_20,
            ]);
            $this->pointsService->award(
                $graded->student,
                'bac_exam_submitted',
                $this->pointsService->pointsForExam((float) $graded->score_out_of_20, $graded->time_spent_seconds ?? 0),
                $graded,
                ['subject' => $graded->mockExam->subject?->slug, 'message' => 'Simulation Bac terminée.'],
            );
            $this->syncCompetencyMastery($graded);
            $this->readinessService->recalculate($graded->student);

            return $graded->fresh(['answers.question.part', 'competencyScores', 'mockExam.subject']);
        });
    }

    public function replayAttempt(ExamAttempt $attempt): ExamAttempt
    {
        return $this->startAttempt($attempt->student, $attempt->mockExam);
    }

    private function ensureAttemptIsActive(ExamAttempt $attempt): void
    {
        abort_if($attempt->status !== 'in_progress', 409, 'Cette tentative est déjà terminée.');
        abort_if($attempt->expires_at && $attempt->expires_at->isPast(), 409, 'Le temps de cet examen est écoulé.');
    }

    private function syncCompetencyMastery(ExamAttempt $attempt): void
    {
        $attempt->competencyScores->each(function (ExamCompetencyScore $score) use ($attempt) {
            $maxScore = max(1, (float) $score->max_score);
            $latestScore = round(((float) $score->score / $maxScore) * 100, 2);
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
