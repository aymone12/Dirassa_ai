<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class FeatureUsageLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_plan_tool_usage_is_limited_with_friendly_response(): void
    {
        Config::set('subscriptions.plans.free.limits.planner_quiz_daily', 1);

        [$user] = $this->makeStudent(['subscription_plan' => 'free']);
        $payload = $this->quizPayload();

        $this->actingAs($user)->postJson('/api/planner/quiz/submit', $payload)
            ->assertOk();

        $this->actingAs($user)->postJson('/api/planner/quiz/submit', $payload)
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('usage.feature', 'planner_quiz_daily')
            ->assertJsonPath('usage.limit', 1);
    }

    public function test_pro_plan_can_use_unlimited_planner_quizzes(): void
    {
        Config::set('subscriptions.plans.pro.limits.planner_quiz_daily', null);

        [$user] = $this->makeStudent([
            'subscription_plan' => 'pro',
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->postJson('/api/planner/quiz/submit', $this->quizPayload())
            ->assertOk();
        $this->actingAs($user)->postJson('/api/planner/quiz/submit', $this->quizPayload())
            ->assertOk();
    }

    private function quizPayload(): array
    {
        return [
            'lesson_id' => 'svt-1',
            'title' => 'La génétique',
            'subject' => 'SVT',
            'answers' => [
                ['question_id' => 'q1', 'selected_answer' => 'La génétique'],
                ['question_id' => 'q2', 'selected_answer' => 'SVT'],
                ['question_id' => 'q3', 'selected_answer' => '30 min étude puis 10 min pause'],
                ['question_id' => 'q4', 'selected_answer' => 'Revoir la vidéo et réessayer le quiz'],
                ['question_id' => 'q5', 'selected_answer' => 'Après un score de 70% ou plus'],
            ],
        ];
    }

    private function makeStudent(array $userAttributes = []): array
    {
        $user = User::factory()->create([
            'role' => 'student',
            ...$userAttributes,
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'full_name' => 'Limited Student',
            'level' => 'BAC_PC',
            'city' => 'Rabat',
        ]);

        return [$user, $student];
    }
}
