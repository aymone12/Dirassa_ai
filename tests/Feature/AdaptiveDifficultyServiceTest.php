<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exercise;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\Subject;
use App\Models\TopicMastery;
use App\Models\User;
use App\Services\AdaptiveDifficultyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdaptiveDifficultyServiceTest extends TestCase
{
    use RefreshDatabase;

    private AdaptiveDifficultyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AdaptiveDifficultyService::class);
    }

    public function test_three_high_scores_trigger_harder_mode(): void
    {
        [$student, $course] = $this->makeExerciseContext();
        $payload = [];

        foreach ([14.5, 15.0, 16.0] as $index => $score) {
            $exercise = $this->makeExercise($course, $index + 1);
            $result = $this->makeResult($student, $exercise, $score);
            $payload = $this->service->recordResult($student, $exercise, $result, $score);
        }

        $this->assertSame('harder', $payload['mode']);
        $this->assertSame('difficile', $payload['recommended_difficulty']);

        $mastery = TopicMastery::first();
        $this->assertSame(3, $mastery->high_score_streak);
    }

    public function test_two_low_scores_trigger_remediation_mode(): void
    {
        [$student, $course] = $this->makeExerciseContext();
        $payload = [];

        foreach ([5.0, 4.0] as $index => $score) {
            $exercise = $this->makeExercise($course, $index + 1);
            $result = $this->makeResult($student, $exercise, $score);
            $payload = $this->service->recordResult($student, $exercise, $result, $score);
        }

        $this->assertSame('remediation', $payload['mode']);
        $this->assertSame('facile', $payload['recommended_difficulty']);
        $this->assertArrayHasKey('remediation', $payload);
        $this->assertNotEmpty($payload['remediation']['video_timestamps']);
    }

    public function test_sm2_updates_interval_and_next_review(): void
    {
        [$student, $course] = $this->makeExerciseContext();
        $exercise = $this->makeExercise($course, 1);
        $result = $this->makeResult($student, $exercise, 15.0);

        $this->service->recordResult($student, $exercise, $result, 15.0);

        $mastery = TopicMastery::first();
        $this->assertSame(1, $mastery->repetitions);
        $this->assertSame(1, $mastery->interval_days);
        $this->assertNotNull($mastery->next_review_at);
    }

    private function makeExerciseContext(): array
    {
        $user = User::factory()->create();
        $student = Student::create([
            'user_id' => $user->id,
            'full_name' => 'Test Student',
            'level' => 'BAC_PC',
        ]);

        $subject = Subject::create([
            'name' => 'SVT',
            'slug' => 'svt',
            'color' => '#0F766E',
        ]);

        $course = Course::create([
            'subject_id' => $subject->id,
            'title' => 'Génétique',
            'level' => 'BAC_PC',
            'difficulty' => 'moyen',
            'is_published' => true,
            'duration_minutes' => 18,
            'duration_seconds' => 1080,
            'youtube_metadata' => ['chapter' => 'Génétique'],
        ]);

        return [$student, $course];
    }

    private function makeExercise(Course $course, int $index): Exercise
    {
        return Exercise::create([
            'course_id' => $course->id,
            'type' => 'qcm',
            'question' => "Question test {$index}",
            'correct_answer' => 'B',
            'points' => 20,
            'difficulty' => 'moyen',
            'sort_order' => $index,
        ]);
    }

    private function makeResult(Student $student, Exercise $exercise, float $score): StudentResult
    {
        $points = (int) round(($score / 20) * $exercise->points);

        return StudentResult::create([
            'student_id' => $student->id,
            'exercise_id' => $exercise->id,
            'answer_submitted' => 'B',
            'is_correct' => $score >= 14,
            'points_earned' => $points,
            'completed_at' => now(),
        ]);
    }
}
