<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlannerQuizFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_complete_planner_quiz_and_earn_points(): void
    {
        [$user, $student] = $this->makeStudent();

        $questions = $this->actingAs($user)->getJson('/api/planner/quiz/questions?lesson_id=svt-1&title=La%20g%C3%A9n%C3%A9tique&subject=SVT')
            ->assertOk()
            ->json('data.questions');

        $answers = collect($questions)
            ->map(fn (array $question) => [
                'question_id' => $question['id'],
                'selected_answer' => $question['correct_answer'],
            ])
            ->all();

        $this->actingAs($user)->postJson('/api/planner/quiz/submit', [
            'lesson_id' => 'svt-1',
            'title' => 'La génétique',
            'subject' => 'SVT',
            'answers' => $answers,
        ])
            ->assertOk()
            ->assertJsonPath('data.tier', 'excellent')
            ->assertJsonPath('data.lesson_status', 'completed');

        $this->assertDatabaseHas('lesson_progress', [
            'student_id' => $student->id,
            'lesson_id' => 'svt-1',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('planner_quiz_attempts', [
            'student_id' => $student->id,
            'lesson_id' => 'svt-1',
            'score_percentage' => 100,
        ]);
        $this->assertDatabaseHas('student_point_events', [
            'student_id' => $student->id,
            'event_type' => 'planner_quiz_completed',
        ]);
    }

    public function test_planner_stats_are_protected(): void
    {
        $this->getJson('/api/planner/stats')->assertUnauthorized();
    }

    private function makeStudent(): array
    {
        $user = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $user->id,
            'full_name' => 'Planner Student',
            'level' => 'BAC_PC',
            'city' => 'Rabat',
        ]);

        return [$user, $student];
    }
}
