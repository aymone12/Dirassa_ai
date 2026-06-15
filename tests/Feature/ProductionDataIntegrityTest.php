<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Exercise;
use App\Models\Student;
use App\Models\StudentActivityEvent;
use App\Models\StudentPointEvent;
use App\Models\StudentResult;
use App\Models\Subject;
use App\Models\User;
use App\Services\DashboardAnalyticsService;
use App\Services\LeaderboardService;
use App\Services\ReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_exercise_submit_creates_activity_points_and_readiness_snapshot(): void
    {
        [$user, $student, $course, $exercise] = $this->makeExerciseContext();

        $this->actingAs($user)->postJson("/api/exercises/{$exercise->id}/submit", [
            'answer' => 'B',
            'time_spent_seconds' => 180,
            'violations_count' => 0,
            'auto_submitted' => false,
        ])->assertOk();

        $this->assertDatabaseHas('student_activity_events', [
            'student_id' => $student->id,
            'event_type' => 'exercise_submitted',
        ]);
        $this->assertDatabaseHas('student_point_events', [
            'student_id' => $student->id,
            'event_type' => 'exercise_submitted',
        ]);
        $this->assertDatabaseHas('student_readiness_snapshots', [
            'student_id' => $student->id,
        ]);
        $this->assertGreaterThan(0, StudentPointEvent::where('student_id', $student->id)->sum('points'));
        $this->assertGreaterThan(0, $student->fresh()->bac_readiness);
    }

    public function test_dashboard_analytics_uses_real_student_results_and_activity(): void
    {
        [, $student, $course, $exercise] = $this->makeExerciseContext();
        $this->makeResult($student, $exercise, 15);
        StudentActivityEvent::create([
            'student_id' => $student->id,
            'event_type' => 'exercise_submitted',
            'duration_seconds' => 600,
            'activity_score' => 12,
            'metadata' => ['course_id' => $course->id],
            'occurred_at' => now(),
        ]);

        $dashboard = app(DashboardAnalyticsService::class)->forStudent($student);

        $this->assertSame('15 / 20', $dashboard['stats']['globalScore']);
        $this->assertSame('10min', $dashboard['stats']['studyTime']);
        $this->assertSame(1, $dashboard['subjectChart']['total']);
        $this->assertSame('SVT', $dashboard['recentResults'][0]['subject']);
    }

    public function test_leaderboard_ranks_students_from_point_events(): void
    {
        [, $first] = $this->makeStudent('First Student', 'Rabat');
        [, $second] = $this->makeStudent('Second Student', 'Fès');

        StudentPointEvent::create([
            'student_id' => $first->id,
            'event_type' => 'exercise_submitted',
            'points' => 120,
            'occurred_at' => now(),
        ]);
        StudentPointEvent::create([
            'student_id' => $second->id,
            'event_type' => 'exercise_submitted',
            'points' => 60,
            'occurred_at' => now(),
        ]);

        $leaderboard = app(LeaderboardService::class)->getLeaderboard($second);

        $this->assertSame('First Student', $leaderboard['students'][0]['name']);
        $this->assertSame(1, $leaderboard['students'][0]['rank']);
        $this->assertSame(2, $leaderboard['currentRank']);
    }

    public function test_readiness_changes_after_new_exercise_result(): void
    {
        [, $student, , $exercise] = $this->makeExerciseContext();

        $this->assertSame(0, $student->bac_readiness);
        $this->makeResult($student, $exercise, 18);

        $snapshot = app(ReadinessService::class)->recalculate($student);

        $this->assertGreaterThan(0, $snapshot->readiness_score);
        $this->assertSame($snapshot->readiness_score, $student->fresh()->bac_readiness);
    }

    private function makeExerciseContext(): array
    {
        [$user, $student] = $this->makeStudent('Production Student', 'Casablanca');
        $subject = Subject::create(['name' => 'SVT', 'slug' => 'svt', 'color' => '#0F766E']);
        $course = Course::create([
            'subject_id' => $subject->id,
            'title' => 'Génétique',
            'level' => 'BAC_PC',
            'difficulty' => 'moyen',
            'is_published' => true,
            'duration_minutes' => 18,
            'duration_seconds' => 1080,
        ]);
        $exercise = Exercise::create([
            'course_id' => $course->id,
            'type' => 'qcm',
            'question' => 'Question test',
            'correct_answer' => 'B',
            'points' => 20,
            'difficulty' => 'moyen',
        ]);

        return [$user, $student, $course, $exercise];
    }

    private function makeStudent(string $name, string $city): array
    {
        $user = User::factory()->create(['name' => $name]);
        $student = Student::create([
            'user_id' => $user->id,
            'full_name' => $name,
            'city' => $city,
            'level' => 'BAC_PC',
            'bac_readiness' => 0,
        ]);

        return [$user, $student];
    }

    private function makeResult(Student $student, Exercise $exercise, float $score): StudentResult
    {
        return StudentResult::create([
            'student_id' => $student->id,
            'exercise_id' => $exercise->id,
            'answer_submitted' => 'B',
            'is_correct' => $score >= 10,
            'points_earned' => (int) round(($score / 20) * $exercise->points),
            'completed_at' => now(),
        ]);
    }
}
