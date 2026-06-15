<?php

namespace Database\Seeders;

use App\Models\AiTutorProgress;
use App\Models\ExamAttempt;
use App\Models\HomeworkQuestion;
use App\Models\LessonProgress;
use App\Models\MockExam;
use App\Models\PlannerQuizAttempt;
use App\Models\Student;
use App\Models\StudentActivityEvent;
use App\Models\StudentLearningSession;
use App\Models\StudentPoint;
use App\Models\User;
use App\Services\StudyScheduleGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoPresentationSeeder extends Seeder
{
    public function run(): void
    {
        $generator = app(StudyScheduleGenerator::class);

        $admin = $this->user('admin@dirassa.ma', 'Admin Dirassa', 'admin');
        $admin->assignRole('admin');

        // Keep a lightweight profile so the common dashboard route has data to render.
        $this->student($admin, [
            'full_name' => 'Admin Dirassa',
            'bac_year' => 2,
            'track' => 'sciences_physiques',
            'is_biof' => true,
            'preferred_language' => 'fr',
            'selected_subjects' => config('bac_subjects.tracks.sciences_physiques.subjects'),
        ]);

        $student1User = $this->user('student1@dirassa.ma', 'Sara Regional 1ère Bac', 'student');
        $student1User->assignRole('student');
        $student1 = $this->student($student1User, [
            'full_name' => 'Sara Benali',
            'school' => 'Lycée Al Massira',
            'city' => 'Rabat',
            'bac_year' => 1,
            'track' => 'regional',
            'demo_account' => true,
            'selected_subjects' => config('bac_subjects.tracks.regional.subjects'),
            'bac_readiness' => 46,
            'subject_levels' => ['arabe' => 4, 'islamic' => 4, 'francais' => 3, 'history_geography' => 3],
        ]);

        $student2User = $this->user('student2@dirassa.ma', 'Yassine Sciences Physiques', 'student');
        $student2User->assignRole('student');
        $student2 = $this->student($student2User, [
            'full_name' => 'Yassine El Amrani',
            'school' => 'Lycée Moulay Youssef',
            'city' => 'Casablanca',
            'bac_year' => 2,
            'track' => 'sciences_physiques',
            'demo_account' => true,
            'selected_subjects' => config('bac_subjects.tracks.sciences_physiques.subjects'),
            'bac_readiness' => 62,
            'subject_levels' => ['math' => 3, 'pc' => 4, 'svt' => 3, 'anglais' => 3, 'philo' => 2],
        ]);

        $this->seedLearningStory($student1, $generator, completed: 2, points: 1180);
        $this->seedLearningStory($student2, $generator, completed: 4, points: 1840);
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'email_verified_at' => Carbon::now(),
                'is_active' => true,
                'preferred_language' => 'fr',
                'subscription_plan' => 'premium',
                'subscription_status' => 'active',
                'subscription_expires_at' => Carbon::now()->addYear(),
            ],
        );
    }

    private function student(User $user, array $attributes): Student
    {
        return Student::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => $attributes['full_name'],
                'school' => $attributes['school'] ?? 'Lycée Demo BacAI',
                'level' => 'BAC_PC',
                'city' => $attributes['city'] ?? 'Casablanca',
                'bio' => 'Compte public de démonstration BacAI.',
                'profile_complete_percent' => 95,
                'is_profile_complete' => true,
                'bac_year' => $attributes['bac_year'],
                'track' => $attributes['track'],
                'selected_subjects' => $attributes['selected_subjects'],
                'subject_levels' => $attributes['subject_levels'] ?? [],
                'bac_readiness' => $attributes['bac_readiness'] ?? 50,
                'onboarding_complete' => true,
                'weeks_until_bac' => 8,
                'school_start_time' => '08:00',
                'school_end_time' => '17:00',
                'daily_study_hours' => 2,
                'preferred_study_start' => '20:00',
                'break_duration_minutes' => 30,
            ],
        );
    }

    private function seedLearningStory(Student $student, StudyScheduleGenerator $generator, int $completed, int $points): void
    {
        $generator->generateWeek($student, Carbon::now()->startOfWeek());

        StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->get()
            ->each(function (StudentLearningSession $session) {
                $session->forceFill([
                    'status' => $session->session_number === 1 ? 'available' : 'locked',
                    'completed_at' => null,
                ])->save();
            });

        $completionCandidates = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->get();

        $subjectFirstSessions = $completionCandidates->groupBy('subject')->map->first()->values();
        $subjectFirstIds = $subjectFirstSessions->pluck('id')->all();
        $sessions = $subjectFirstSessions
            ->merge($completionCandidates->reject(fn (StudentLearningSession $session) => in_array($session->id, $subjectFirstIds, true)))
            ->take($completed);

        foreach ($sessions as $index => $session) {
            /** @var StudentLearningSession $session */
            $session->forceFill([
                'status' => 'completed',
                'completed_at' => Carbon::now()->subDays($completed - $index),
            ])->save();

            LessonProgress::updateOrCreate(
                ['student_id' => $student->id, 'lesson_id' => $session->lesson_id],
                [
                    'video_id' => $session->video_id,
                    'video_position_sec' => 0,
                    'status' => 'completed',
                    'minutes_studied' => 45,
                ],
            );

            PlannerQuizAttempt::updateOrCreate(
                ['student_id' => $student->id, 'lesson_id' => $session->lesson_id],
                [
                    'subject' => $this->plannerSubject($session->subject),
                    'lesson_title' => $session->title,
                    'score_percentage' => min(95, 72 + ($index * 5)),
                    'points_earned' => 10 + $index,
                    'answers' => [['question_id' => 'demo', 'selected_answer' => 'A']],
                    'score_result' => ['score_pct' => min(95, 72 + ($index * 5)), 'passed' => true],
                    'completed_at' => Carbon::now()->subDays($completed - $index),
                ],
            );
        }

        $generator->unlockNextSessions($student);
        $generator->generateWeek($student, Carbon::now()->startOfWeek());

        $current = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('status', '!=', 'completed')
            ->orderBy('subject')
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->first();

        if ($current) {
            AiTutorProgress::updateOrCreate(
                ['student_id' => $student->id, 'subject' => $current->subject],
                [
                    'chapter' => $current->chapter,
                    'current_session' => $current->session_number,
                    'completed_sessions' => $sessions->where('subject', $current->subject)->pluck('session_number')->values()->all(),
                    'last_summary' => "Demo memory: continue {$current->subject} at {$current->chapter}, session {$current->session_number}.",
                    'last_interaction_at' => Carbon::now()->subHours(6),
                ],
            );

            HomeworkQuestion::query()
                ->where('student_id', $student->id)
                ->where('question', "Continue {$current->subject} -> {$current->chapter}")
                ->delete();

            HomeworkQuestion::create([
                'student_id' => $student->id,
                'subject' => $current->subject,
                'level' => $student->level,
                'question' => "Continue {$current->subject} -> {$current->chapter}",
                'ai_response' => "Excellent, on continue avec Session {$current->session_number}: {$current->title}. NOW YOU TRY: rappelle-moi l'idée principale de la session précédente.",
            ]);
        }

        $mockExam = MockExam::query()->where('is_published', true)->first();

        if ($mockExam) {
            ExamAttempt::updateOrCreate(
                ['student_id' => $student->id, 'mock_exam_id' => $mockExam->id, 'attempt_number' => 1],
                [
                    'status' => 'graded',
                    'started_at' => Carbon::now()->subDays(5),
                    'submitted_at' => Carbon::now()->subDays(5)->addHours(2),
                    'time_spent_seconds' => 7200,
                    'score_out_of_20' => 14.5,
                    'auto_score' => 14.5,
                    'manual_score_pending' => false,
                ],
            );
        }

        StudentPoint::updateOrCreate(
            ['student_id' => $student->id],
            [
                'total_points' => $points,
                'weekly_points' => 260,
                'monthly_points' => 790,
                'rank_global' => max(1, 80 - (int) floor($points / 100)),
                'rank_level' => max(1, 35 - (int) floor($points / 150)),
                'rank_city' => max(1, 15 - (int) floor($points / 250)),
                'streak_days' => 6,
                'longest_streak' => 12,
                'last_activity_date' => Carbon::now()->toDateString(),
                'badge_data' => ['demo-ready', 'planner-active', 'ai-tutor'],
            ],
        );

        StudentActivityEvent::query()
            ->where('student_id', $student->id)
            ->whereIn('event_type', ['course_progressed', 'homework_ai_asked', 'planner_quiz_completed'])
            ->delete();

        foreach (['course_progressed', 'homework_ai_asked', 'planner_quiz_completed'] as $offset => $event) {
            StudentActivityEvent::create([
                'student_id' => $student->id,
                'event_type' => $event,
                'duration_seconds' => 1800,
                'activity_score' => 10 + $offset,
                'metadata' => ['demo' => true],
                'occurred_at' => Carbon::now()->subDays($offset),
            ]);
        }
    }

    private function plannerSubject(string $subject): string
    {
        return match ($subject) {
            'Mathematics' => 'Mathématiques',
            'Physics & Chemistry' => 'Physique-Chimie',
            'Life & Earth Sciences' => 'SVT',
            'Arabic Language & Literature' => 'Langue Arabe',
            'French' => 'Français',
            'English' => 'Anglais',
            'Philosophy' => 'Philosophie',
            default => $subject,
        };
    }
}
