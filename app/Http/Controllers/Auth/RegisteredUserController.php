<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        $plan = request()->query('plan');

        if (in_array($plan, ['pro', 'premium'], true)) {
            session(['intended_plan' => $plan]);
        }

        return Inertia::render('Auth/Register', [
            'selectedPlan' => in_array($plan, ['pro', 'premium'], true) ? $plan : null,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $locale = session('locale', 'fr');

        if (! in_array($locale, ['fr', 'ar', 'en'], true)) {
            $locale = 'fr';
        }

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => 'student',
            'preferred_language' => $locale,
            'subscription_plan' => 'free',
            'subscription_status' => 'active',
        ]);

        $user->assignRole('student');

        Student::firstOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => $user->name,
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

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('verification.notice', absolute: false));
    }
}
