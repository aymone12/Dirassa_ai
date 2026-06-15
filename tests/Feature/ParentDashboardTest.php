<?php

namespace Tests\Feature;

use App\Jobs\SendParentInactivityAlerts;
use App\Jobs\SendParentWeeklySummary;
use App\Mail\ParentWeeklySummaryMail;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Student;
use App\Models\StudentActivityEvent;
use App\Models\StudentResult;
use App\Models\StudySession;
use App\Models\Subject;
use App\Models\User;
use App\Services\ParentDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ParentDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('parent-dashboard.view', 'web');
        Permission::findOrCreate('billing.manage', 'web');
        Role::findOrCreate('parent', 'web')->givePermissionTo('parent-dashboard.view', 'billing.manage');
    }

    public function test_only_famille_parent_can_access_parent_dashboard(): void
    {
        [$parent] = $this->makeParentContext('premium');

        $this->actingAs($parent)->get('/parent/dashboard')
            ->assertRedirect(route('billing.index'));

        $parent->update(['subscription_plan' => 'famille']);

        $this->actingAs($parent)->get('/parent/dashboard')
            ->assertOk();
    }

    public function test_parent_metrics_are_calculated_from_real_student_records(): void
    {
        [, $student, , $exercise] = $this->makeParentContext();
        StudentActivityEvent::create([
            'student_id' => $student->id,
            'event_type' => 'course_progressed',
            'duration_seconds' => 3600,
            'activity_score' => 20,
            'occurred_at' => now(),
        ]);
        StudentResult::create([
            'student_id' => $student->id,
            'exercise_id' => $exercise->id,
            'answer_submitted' => 'B',
            'is_correct' => true,
            'points_earned' => 15,
            'completed_at' => now(),
        ]);
        StudySession::create([
            'student_id' => $student->id,
            'slot' => 'Matin',
            'subject' => 'SVT',
            'topic' => 'Génétique',
            'scheduled_start_at' => now()->subDay()->hour(8),
            'scheduled_end_at' => now()->subDay()->hour(9),
            'status' => 'missed',
        ]);

        $metrics = app(ParentDashboardService::class)->metricsFor($student);

        $this->assertSame('1h 0min', $metrics['weeklyStudyTime']);
        $this->assertSame(15.0, $metrics['averageScore']);
        $this->assertSame('SVT', $metrics['subjectScores'][0]['subject']);
        $this->assertCount(1, $metrics['missedSessions']);
    }

    public function test_parent_can_update_study_goals_for_linked_student(): void
    {
        [$parent, $student] = $this->makeParentContext();

        $this->actingAs($parent)->patchJson("/api/parent/students/{$student->id}/goals", [
            'weekly_study_minutes' => 420,
            'minimum_average_score' => 14,
            'weekly_exercises_target' => 25,
            'alert_on_inactivity' => true,
        ])->assertOk();

        $this->assertDatabaseHas('parent_study_goals', [
            'parent_user_id' => $parent->id,
            'student_id' => $student->id,
            'weekly_study_minutes' => 420,
            'minimum_average_score' => 14,
            'weekly_exercises_target' => 25,
        ]);
    }

    public function test_weekly_summary_and_inactivity_alert_send_parent_emails(): void
    {
        Mail::fake();
        [$parent] = $this->makeParentContext();

        app(SendParentWeeklySummary::class)->handle(app(ParentDashboardService::class));
        Mail::assertSent(ParentWeeklySummaryMail::class, fn ($mail) => $mail->parent->is($parent) && $mail->type === 'weekly');

        app(SendParentInactivityAlerts::class)->handle(app(ParentDashboardService::class));
        Mail::assertSent(ParentWeeklySummaryMail::class, fn ($mail) => $mail->parent->is($parent) && $mail->type === 'inactive');
    }

    private function makeParentContext(string $plan = 'famille'): array
    {
        $parent = User::factory()->create([
            'role' => 'parent',
            'subscription_plan' => $plan,
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonth(),
        ]);
        $parent->assignRole('parent');

        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'full_name' => 'Salma Test',
            'level' => 'BAC_PC',
            'city' => 'Rabat',
            'bac_readiness' => 40,
        ]);
        $parent->parentStudents()->attach($student->id, [
            'relationship' => 'parent',
            'is_primary' => true,
            'linked_at' => now(),
        ]);

        $subject = Subject::create(['name' => 'SVT', 'slug' => 'svt', 'color' => '#0F766E']);
        $course = Course::create([
            'subject_id' => $subject->id,
            'title' => 'Génétique',
            'level' => 'BAC_PC',
            'difficulty' => 'moyen',
            'is_published' => true,
        ]);
        $exercise = Exercise::create([
            'course_id' => $course->id,
            'type' => 'qcm',
            'question' => 'Question test',
            'correct_answer' => 'B',
            'points' => 20,
            'difficulty' => 'moyen',
        ]);

        app(ParentDashboardService::class)->dashboardFor($parent, $student->id);

        return [$parent, $student, $course, $exercise];
    }
}
