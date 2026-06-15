<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\MockExam;
use App\Models\MockExamPart;
use App\Models\MockExamQuestion;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSimulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_start_attempt_with_three_hour_expiry(): void
    {
        [$user, $exam] = $this->makeContext();

        $response = $this->actingAs($user)->postJson("/api/exam-simulator/{$exam->id}/start");

        $response->assertOk();
        $attempt = ExamAttempt::first();
        $this->assertSame(1, $attempt->attempt_number);
        $this->assertEquals(10800, $attempt->started_at->diffInSeconds($attempt->expires_at));
    }

    public function test_submit_auto_grades_qcm_and_flags_open_answer_for_review(): void
    {
        [$user, $exam, $qcm, $open] = $this->makeContext();
        $attemptId = $this->actingAs($user)->postJson("/api/exam-simulator/{$exam->id}/start")->json('data.attempt.id');

        $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/answers", [
            'question_id' => $qcm->id,
            'answer' => 'B',
            'time_spent_seconds' => 120,
        ])->assertOk();

        $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/answers", [
            'question_id' => $open->id,
            'answer' => 'Réponse ouverte à corriger selon le barème.',
            'time_spent_seconds' => 420,
        ])->assertOk();

        $response = $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/submit");

        $response->assertOk()
            ->assertJsonPath('data.attempt.status', 'under_review')
            ->assertJsonPath('data.attempt.manual_score_pending', true);

        $this->assertDatabaseHas('exam_attempt_answers', [
            'mock_exam_question_id' => $qcm->id,
            'is_auto_graded' => true,
            'is_correct' => true,
            'points_awarded' => 1,
        ]);
        $this->assertDatabaseHas('exam_attempt_answers', [
            'mock_exam_question_id' => $open->id,
            'needs_manual_review' => true,
        ]);
        $this->assertDatabaseHas('exam_competency_scores', ['competency' => 'genetique']);
    }

    public function test_replay_creates_next_attempt_and_report_downloads_pdf(): void
    {
        [$user, $exam, $qcm] = $this->makeContext();
        $attemptId = $this->actingAs($user)->postJson("/api/exam-simulator/{$exam->id}/start")->json('data.attempt.id');

        $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/answers", [
            'question_id' => $qcm->id,
            'answer' => 'B',
        ])->assertOk();
        $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/submit")->assertOk();

        $this->actingAs($user)->get("/api/exam-attempts/{$attemptId}/report")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->get("/simulateur/rapport/{$attemptId}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $response = $this->actingAs($user)->postJson("/api/exam-attempts/{$attemptId}/replay");

        $response->assertOk()->assertJsonPath('data.attempt.attempt_number', 2);
    }

    private function makeContext(): array
    {
        $user = User::factory()->create();
        $student = Student::create([
            'user_id' => $user->id,
            'full_name' => 'Test Student',
            'level' => 'BAC_PC',
        ]);

        $subject = Subject::create(['name' => 'SVT', 'slug' => 'svt', 'color' => '#0F766E']);
        $exam = MockExam::create([
            'subject_id' => $subject->id,
            'title' => 'Simulation test SVT',
            'duration_seconds' => 10800,
            'total_points' => 3,
            'is_published' => true,
        ]);
        $part = MockExamPart::create([
            'mock_exam_id' => $exam->id,
            'part_number' => 1,
            'title' => 'Génétique',
            'points_max' => 3,
        ]);
        $qcm = MockExamQuestion::create([
            'mock_exam_part_id' => $part->id,
            'question_number' => '1.1',
            'type' => 'qcm',
            'question' => 'Question QCM',
            'options' => ['A', 'B', 'C', 'D'],
            'correct_answer' => 'B',
            'competency' => 'genetique',
            'points' => 1,
            'auto_gradable' => true,
        ]);
        $open = MockExamQuestion::create([
            'mock_exam_part_id' => $part->id,
            'question_number' => '1.2',
            'type' => 'probleme',
            'question' => 'Question ouverte',
            'correct_answer' => 'Réponse attendue',
            'competency' => 'genetique',
            'points' => 2,
            'auto_gradable' => false,
        ]);

        return [$user, $exam, $qcm, $open, $student];
    }
}
