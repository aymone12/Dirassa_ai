<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamAnswer;
use App\Models\ExamAttemptAnswer;
use App\Models\ExamCompetencyScore;
use App\Models\MockExamQuestion;
use Illuminate\Support\Collection;

class ExamGradingService
{
    public function autoGrade(ExamAttempt $attempt): ExamAttempt
    {
        $attempt->loadMissing('examAnswers');

        $attempt->examAnswers()
            ->whereNotNull('answer_text')
            ->where('answer_text', '!=', '')
            ->get()
            ->each(function (ExamAnswer $answer) {
                $answer->update([
                    'flagged_for_review' => true,
                    'is_auto_graded' => false,
                    'is_correct' => null,
                ]);
            });

        $this->calculateStats($attempt);

        $attempt->update([
            'needs_review' => true,
            'status' => 'submitted',
        ]);

        return $attempt->fresh(['exam.subject', 'examAnswers']);
    }

    public function calculateStats(ExamAttempt $attempt): ExamAttempt
    {
        $answers = $attempt->examAnswers()->get();
        $timeByPart = $answers
            ->groupBy('part_number')
            ->mapWithKeys(fn (Collection $partAnswers, int|string $partNumber) => [
                "part{$partNumber}" => [
                    'time_spent_seconds' => $partAnswers->sum('time_spent_seconds'),
                    'answers_count' => $partAnswers->count(),
                ],
            ])
            ->all();

        $attempt->update([
            'time_spent_seconds' => $answers->sum('time_spent_seconds'),
            'score_breakdown' => $timeByPart,
        ]);

        return $attempt->fresh();
    }

    public function gradeAttempt(ExamAttempt $attempt): ExamAttempt
    {
        $attempt->loadMissing('mockExam.parts.questions', 'answers.question');
        $answers = $attempt->answers->keyBy('mock_exam_question_id');
        $manualPending = false;
        $autoScore = 0.0;

        foreach ($attempt->mockExam->parts as $part) {
            foreach ($part->questions as $question) {
                $answer = $answers->get($question->id)
                    ?? $this->createBlankAnswer($attempt, $question);

                $graded = $this->gradeAnswer($question, (string) $answer->answer_text);
                $answer->update($graded);
                $manualPending = $manualPending || $graded['needs_manual_review'];
                $autoScore += (float) $graded['points_awarded'];
            }
        }

        $this->syncCompetencyScores($attempt->fresh(['answers.question']));

        $attempt->update([
            'status' => $manualPending ? 'under_review' : 'submitted',
            'submitted_at' => now(),
            'time_spent_seconds' => $attempt->answers()->sum('time_spent_seconds'),
            'auto_score' => $autoScore,
            'score_out_of_20' => $this->scoreOutOf20($autoScore, (float) $attempt->mockExam->total_points),
            'manual_score_pending' => $manualPending,
        ]);

        return $attempt->fresh(['answers.question.part', 'competencyScores', 'mockExam.subject']);
    }

    public function gradeAnswer(MockExamQuestion $question, string $answerText): array
    {
        if (! $question->auto_gradable || in_array($question->type, ['probleme', 'schema'], true)) {
            return [
                'is_auto_graded' => false,
                'is_correct' => null,
                'points_awarded' => 0,
                'needs_manual_review' => true,
            ];
        }

        $isCorrect = $this->normalize($answerText) === $this->normalize((string) $question->correct_answer);

        return [
            'is_auto_graded' => true,
            'is_correct' => $isCorrect,
            'points_awarded' => $isCorrect ? $question->points : 0,
            'needs_manual_review' => false,
        ];
    }

    private function createBlankAnswer(ExamAttempt $attempt, MockExamQuestion $question): ExamAttemptAnswer
    {
        return ExamAttemptAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'mock_exam_question_id' => $question->id,
            'answer_text' => '',
            'needs_manual_review' => ! $question->auto_gradable,
        ]);
    }

    private function syncCompetencyScores(ExamAttempt $attempt): void
    {
        $attempt->competencyScores()->delete();

        $attempt->answers
            ->groupBy(fn (ExamAttemptAnswer $answer) => $answer->question->competency)
            ->each(function (Collection $answers, string $competency) use ($attempt) {
                ExamCompetencyScore::create([
                    'exam_attempt_id' => $attempt->id,
                    'competency' => $competency,
                    'score' => $answers->sum('points_awarded'),
                    'max_score' => $answers->sum(fn (ExamAttemptAnswer $answer) => $answer->question->points),
                    'time_spent_seconds' => $answers->sum('time_spent_seconds'),
                ]);
            });
    }

    private function scoreOutOf20(float $score, float $maxScore): float
    {
        if ($maxScore <= 0) {
            return 0;
        }

        return round(($score / $maxScore) * 20, 2);
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
