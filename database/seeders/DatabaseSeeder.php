<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\StudentPoint;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            SubjectSeeder::class,
        ]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@dirassa.ma'],
            [
                'name' => 'Admin Dirassa',
                'password' => 'password',
                'role' => 'admin',
                'email_verified_at' => now(),
            ],
        );
        $admin->assignRole('admin');

        $student = User::updateOrCreate(
            ['email' => 'student@dirassa.ma'],
            [
                'name' => 'Student Test',
                'password' => 'password',
                'role' => 'student',
                'email_verified_at' => now(),
            ],
        );
        $student->assignRole('student');

        $studentProfile = Student::updateOrCreate(
            ['user_id' => $student->id],
            [
                'full_name' => 'Yassine El Amrani',
                'school' => 'Lycée Moulay Youssef',
                'level' => 'BAC_PC',
                'bac_year' => 2,
                'track' => 'svt',
                'is_biof' => true,
                'preferred_language' => 'fr',
                'selected_subjects' => config('bac_subjects.tracks.svt.subjects'),
                'city' => 'Casablanca',
                'parent_name' => 'Mohamed El Amrani',
                'parent_phone' => '+212600000000',
                'bio' => 'Élève Bac Sciences motivé par la préparation progressive.',
                'profile_complete_percent' => 85,
                'is_profile_complete' => true,
                'schedule_data' => [
                    'bac_date' => now()->addWeeks(8)->toDateString(),
                    'preferred_slots' => ['soir', 'weekend'],
                ],
                'subject_levels' => [
                    'svt' => 4,
                    'pc' => 3,
                    'math' => 3,
                    'francais' => 4,
                    'arabe' => 4,
                    'anglais' => 3,
                    'philo' => 2,
                ],
                'bac_readiness' => 58,
                'onboarding_complete' => true,
                'weeks_until_bac' => 8,
            ],
        );

        StudentPoint::updateOrCreate(
            ['student_id' => $studentProfile->id],
            [
                'total_points' => 1840,
                'weekly_points' => 260,
                'monthly_points' => 790,
                'rank_global' => 47,
                'rank_level' => 18,
                'rank_city' => 9,
                'streak_days' => 7,
                'longest_streak' => 12,
                'last_activity_date' => now()->toDateString(),
                'badge_data' => ['premier-pas', 'semaine-parfaite', 'top-50'],
            ],
        );

        $this->call([
            CourseSeeder::class,
            ExerciseSeeder::class,
            ExamSeeder::class,
            MockExamSeeder::class,
            DemoPresentationSeeder::class,
        ]);
    }
}
