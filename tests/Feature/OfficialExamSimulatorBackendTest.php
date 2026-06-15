<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialExamSimulatorBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_start_save_submit_and_view_official_exam_attempt(): void
    {
        [$user, $exam] = $this->makeContext();

        $this->actingAs($user)->get('/simulateur')->assertOk();

        $this->actingAs($user)->post('/simulateur/start', [
            'exam_id' => $exam->id,
        ])->assertOk();

        $attempt = ExamAttempt::query()->where('user_id', $user->id)->where('exam_id', $exam->id)->first();
        $this->assertNotNull($attempt);
        $this->assertSame(1, $attempt->attempt_number);
        $this->assertSame('in_progress', $attempt->status);

        $this->actingAs($user)->postJson('/simulateur/answer', [
            'attempt_id' => $attempt->id,
            'question_label' => 'Q1.a',
            'part_number' => 1,
            'answer_text' => 'Réponse structurée à corriger.',
            'time_spent_seconds' => 240,
        ])->assertOk()->assertJson(['saved' => true]);

        $this->assertDatabaseHas('exam_answers', [
            'attempt_id' => $attempt->id,
            'question_label' => 'Q1.a',
            'time_spent_seconds' => 240,
        ]);

        $this->actingAs($user)->post('/simulateur/submit', [
            'attempt_id' => $attempt->id,
            'violations_count' => 1,
        ])->assertOk();

        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertTrue($attempt->needs_review);
        $this->assertSame(240, $attempt->time_spent_seconds);
        $this->assertSame(1, $attempt->violations_count);
        $this->assertTrue(ExamAnswer::query()->needsReview()->where('attempt_id', $attempt->id)->exists());

        $this->actingAs($user)->get("/simulateur/resultats/{$attempt->id}")->assertOk();
        $this->actingAs($user)->get('/simulateur/historique')->assertOk();
    }

    public function test_cannot_create_second_in_progress_attempt_for_same_exam(): void
    {
        [$user, $exam] = $this->makeContext();

        $this->actingAs($user)->post('/simulateur/start', ['exam_id' => $exam->id])->assertOk();
        $this->actingAs($user)->post('/simulateur/start', ['exam_id' => $exam->id])->assertOk();

        $this->assertSame(1, ExamAttempt::query()
            ->where('user_id', $user->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'in_progress')
            ->count());
    }

    private function makeContext(): array
    {
        $user = User::factory()->create();
        $subject = Subject::create([
            'name' => 'SVT',
            'slug' => 'svt',
            'color' => '#0F766E',
            'is_active' => true,
        ]);
        $exam = Exam::create([
            'subject_id' => $subject->id,
            'title' => 'BAC SVT 2025',
            'description' => 'Examen officiel de test.',
            'pdf_url' => '/storage/exams/bac-svt-2025.pdf',
            'level' => 'BAC_PC',
            'exam_year' => 2025,
            'session' => 'normale',
            'file_path' => 'exams/bac-svt-2025.pdf',
            'region' => 'National',
            'exam_type' => 'nationale',
            'downloads_count' => 0,
        ]);

        return [$user, $exam];
    }
}
