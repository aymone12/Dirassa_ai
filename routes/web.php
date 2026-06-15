<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\ExamReportController;
use App\Http\Controllers\ExamSimulatorController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentDashboardController;
use App\Http\Controllers\PlannerPageController;
use App\Http\Controllers\ProfileController;
use App\Models\ExamAttempt;
use App\Models\MockExam;
use App\Services\DashboardAnalyticsService;
use App\Services\ExamAccessService;
use App\Services\LeaderboardService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public routes
Route::get('/', function () {
    return Inertia::render('Landing/Index');
})->name('home');

Route::post('/language', [LanguageController::class, 'update'])->name('language.update');

// Authenticated app routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/onboarding', function () {
        $student = request()->user()->student;
        $track = (int) ($student?->bac_year ?? 2) === 1 ? 'regional' : ($student?->track ?? 'svt');

        if ($student?->onboarding_complete) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('App/Onboarding', [
            'onboarding' => [
                'onboarding_complete' => false,
                'bac_readiness' => $student?->bac_readiness ?? 0,
                'name' => $student?->full_name ?? request()->user()->name,
                'bac_year' => $student?->bac_year ?? 2,
                'track' => $track,
                'city' => $student?->city ?? '',
                'selected_subjects' => $student?->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []),
                'school_start_time' => $student?->school_start_time ? substr((string) $student->school_start_time, 0, 5) : '08:00',
                'school_end_time' => $student?->school_end_time ? substr((string) $student->school_end_time, 0, 5) : '17:00',
                'arrival_home_time' => $student?->arrival_home_time ? substr((string) $student->arrival_home_time, 0, 5) : '20:00',
                'school_days' => $student?->school_days ?? [1, 2, 3, 4, 5, 6],
                'target_grade' => $student?->target_grade ?? 16,
                'daily_study_hours' => $student?->daily_study_hours ?? 2,
                'preferred_study_start' => $student?->preferred_study_start ? substr((string) $student->preferred_study_start, 0, 5) : '20:00',
                'break_duration_minutes' => $student?->break_duration_minutes ?? 30,
            ],
        ]);
    })->middleware('permission:dashboard.view')->name('onboarding');

    Route::get('/dashboard', function (DashboardAnalyticsService $analytics) {
        $student = request()->user()->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        if (! $student->onboarding_complete) {
            return redirect()->route('onboarding');
        }

        return Inertia::render('App/Dashboard', [
            'dashboard' => $analytics->forStudent($student),
        ]);
    })->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('/parent/dashboard', [ParentDashboardController::class, 'index'])
        ->middleware(['permission:parent-dashboard.view', 'subscription:famille'])
        ->name('parent.dashboard');

    Route::get('/courses', function () {
        return Inertia::render('Courses/Index');
    })->middleware('permission:courses.view')->name('courses.index');

    Route::get('/courses/planner-lessons/{lessonId}', function (string $lessonId) {
        return Inertia::render('Courses/PlannerLessonShow', ['lessonId' => $lessonId]);
    })->middleware('permission:courses.view')->name('courses.planner-lessons.show');

    Route::get('/courses/{id}', function (int $id) {
        return Inertia::render('Courses/Show', ['courseId' => $id]);
    })->middleware('permission:courses.view')->name('courses.show');

    Route::get('/subjects/{subject}', function (string $subject) {
        return Inertia::render('Subjects/Show', ['subject' => $subject]);
    })->middleware('permission:courses.view')->name('subjects.show');

    Route::get('/exercises', function () {
        return Inertia::render('Courses/Index');
    })->middleware('permission:exercises.view')->name('exercises.index');

    Route::get('/homework', function () {
        $student = request()->user()->student;
        $track = $student?->track ?? 'sciences_physiques';

        return Inertia::render('Homework/Index', [
            'tutorProfile' => [
                'name' => $student?->full_name ?? request()->user()->name,
                'bac_year' => $student?->bac_year ?? 2,
                'track' => $track,
                'selected_subjects' => $student?->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []),
                'progress' => $student
                    ? $student->aiTutorProgress()
                        ->get(['subject', 'chapter', 'current_session', 'completed_sessions', 'last_summary', 'last_interaction_at'])
                        ->keyBy('subject')
                    : [],
            ],
        ]);
    })->middleware('permission:homework.use')->name('homework.index');

    Route::get('/planner', [PlannerPageController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('planner.index');

    Route::get('/exams', function () {
        return Inertia::render('Exams/Index');
    })->middleware('permission:exams.view')->name('exams.index');

    Route::get('/admin/exams', function () {
        return Inertia::render('Admin/Exams/Index');
    })->middleware('permission:exams.manage')->name('admin.exams.index');

    Route::prefix('simulateur')->name('simulateur.')->group(function () {
        Route::get('/', [ExamSimulatorController::class, 'index'])->name('index');
        Route::post('/start', [ExamSimulatorController::class, 'start'])
            ->middleware('usage:exam_attempts_monthly')
            ->name('start');
        Route::post('/answer', [ExamSimulatorController::class, 'saveAnswer'])->name('answer');
        Route::post('/submit', [ExamSimulatorController::class, 'submit'])->name('submit');
        Route::get('/resultats/{attemptId}', [ExamSimulatorController::class, 'results'])->name('results');
        Route::get('/historique', [ExamSimulatorController::class, 'history'])->name('history');
        Route::get('/rapport/{attemptId}', [ExamReportController::class, 'download'])->name('rapport');
    });

    Route::get('/exam-simulator/{mockExam}', function (MockExam $mockExam) {
        $student = request()->user()->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');
        abort_unless(app(ExamAccessService::class)->canAccessMockExam($student, $mockExam->load('subject')), 403);

        return Inertia::render('App/ExamSimulator', ['mockExamId' => $mockExam->id]);
    })->middleware('permission:exams.view')->name('exam-simulator.show');

    Route::get('/exam-simulator/{mockExam}/results/{attempt}', function (MockExam $mockExam, ExamAttempt $attempt) {
        $student = request()->user()->student;
        abort_unless($attempt->mock_exam_id === $mockExam->id, 404);
        abort_unless($student?->id === $attempt->student_id, 403);
        abort_unless(app(ExamAccessService::class)->canAccessMockExam($student, $mockExam->load('subject')), 403);

        return Inertia::render('App/ExamResults', [
            'mockExamId' => $mockExam->id,
            'attemptId' => $attempt->id,
        ]);
    })->middleware('permission:exams.view')->name('exam-simulator.results');

    Route::get('/leaderboard', function (LeaderboardService $leaderboard) {
        $student = request()->user()->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return Inertia::render('App/Leaderboard', [
            'leaderboard' => $leaderboard->getLeaderboard(
                $student,
                request('period', 'semaine'),
                request('city'),
                request('subject', 'Global'),
            ),
        ]);
    })->middleware('permission:leaderboard.view')->name('leaderboard.index');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('permission:notifications.view')
        ->name('notifications.index');

    Route::get('/settings', function () {
        return Inertia::render('Settings/Index');
    })->middleware('permission:settings.manage')->name('settings.index');

    Route::get('/abonnement', [AbonnementController::class, 'index'])->middleware('permission:billing.manage')->name('abonnement');
    Route::post('/abonnement/upgrade', [AbonnementController::class, 'upgrade'])->middleware('permission:billing.manage')->name('abonnement.upgrade');
    Route::post('/abonnement/cancel', [AbonnementController::class, 'cancel'])->middleware('permission:billing.manage')->name('abonnement.cancel');
    Route::get('/billing', [BillingController::class, 'index'])->middleware('permission:billing.manage')->name('billing.index');
    Route::get('/billing/checkout/{plan}', [BillingController::class, 'checkout'])->middleware('permission:billing.manage')->name('billing.checkout');
    Route::post('/billing/pay', [BillingController::class, 'process'])->middleware('permission:billing.manage')->name('billing.pay');
    Route::post('/billing/free', [BillingController::class, 'selectFree'])->middleware('permission:billing.manage')->name('billing.free');
});

// Profile routes (auth only, no verified middleware)
Route::middleware('auth')->group(function () {
    Route::get('/billing/intent/{plan}', function (string $plan) {
        if (in_array($plan, ['pro', 'premium', 'famille'], true)) {
            session(['intended_plan' => $plan]);
        }

        if (! auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->route('billing.checkout', $plan);
    })->name('billing.intent');

    Route::get('/profile', [ProfileController::class, 'edit'])->middleware('permission:profile.manage')->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('permission:profile.manage')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('permission:data.delete')->name('profile.destroy');
});

require __DIR__.'/auth.php';
