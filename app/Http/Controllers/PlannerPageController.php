<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\StudyScheduleGenerator;
use Inertia\Inertia;

class PlannerPageController extends Controller
{
    public function index(StudyScheduleGenerator $schedule)
    {
        $student = Student::firstOrCreate(
            ['user_id' => request()->user()->id],
            [
                'full_name' => request()->user()->name,
                'level' => 'BAC_PC',
                'bac_year' => 2,
                'track' => 'svt',
                'selected_subjects' => config('bac_subjects.tracks.svt.subjects', []),
                'profile_complete_percent' => 35,
                'is_profile_complete' => false,
                'onboarding_complete' => false,
                'school_start_time' => '08:00',
                'school_end_time' => '17:00',
                'arrival_home_time' => '20:00',
                'school_days' => [1, 2, 3, 4, 5, 6],
                'daily_study_hours' => 2,
                'preferred_study_start' => '20:00',
                'break_duration_minutes' => 30,
            ],
        );

        if (! $student->onboarding_complete) {
            return redirect()->route('onboarding');
        }

        $schedule->generateWeek($student);

        return Inertia::render('Planner/Index');
    }
}
