<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\Admin\ExamManagementController;
use App\Http\Controllers\Api\AiTutorController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\ExamSimulatorController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\HomeworkController;
use App\Http\Controllers\Api\LeaderboardController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\PlannerController;
use App\Http\Controllers\Api\SubjectLearningController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // Dashboard
    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    // Notifications
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);
    Route::delete('/notifications', [NotificationController::class, 'destroyAll']);

    // Courses
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::post('/courses/{course}/progress', [CourseController::class, 'updateProgress']);

    // Subject learning page
    Route::get('/subjects/{subject}/learning-page', [SubjectLearningController::class, 'show']);

    // Exercises
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show']);
    Route::post('/exercises/{exercise}/submit', [ExerciseController::class, 'submit']);
    Route::post('/exercises/generate', [ExerciseController::class, 'generate']);

    // Documents
    Route::post('/documents/upload', [DocumentController::class, 'upload']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::delete('/documents/{id}', [DocumentController::class, 'destroy']);

    // Homework
    Route::post('/homework', [HomeworkController::class, 'store']);
    Route::get('/homework', [HomeworkController::class, 'index']);
    Route::post('/ai-tutor/messages', [AiTutorController::class, 'store']);

    // Study planner
    Route::get('/planner/sessions', [PlannerController::class, 'sessions']);
    Route::get('/planner/youtube-search', [PlannerController::class, 'youtubeSearch']);
    Route::post('/planner/videos/{lessonId}/override', [PlannerController::class, 'overrideVideo'])
        ->middleware('permission:planner.video.manage');
    Route::post('/planner/progress', [PlannerController::class, 'saveProgress']);
    Route::get('/planner/progress', [PlannerController::class, 'getProgress']);
    Route::post('/planner/video/start', [PlannerController::class, 'startVideo']);
    Route::post('/planner/video/progress', [PlannerController::class, 'updateVideoProgress']);
    Route::post('/planner/video/finish', [PlannerController::class, 'finishVideo']);
    Route::get('/planner/lessons/{lessonId}/exercises', [PlannerController::class, 'lessonExercises']);
    Route::post('/planner/lessons/{lessonId}/exercises/check', [PlannerController::class, 'checkLessonExercise']);
    Route::post('/planner/lessons/{lessonId}/homework', [PlannerController::class, 'submitLessonHomework']);
    Route::get('/planner/quiz/questions', [PlannerController::class, 'quizQuestions']);
    Route::post('/planner/quiz/submit', [PlannerController::class, 'submitQuiz'])
        ->middleware('usage:planner_quiz_daily');
    Route::get('/planner/stats', [PlannerController::class, 'stats']);

    // Exams
    Route::get('/exams', [ExamController::class, 'index']);
    Route::get('/exams/{exam}', [ExamController::class, 'show']);
    Route::middleware('permission:exams.manage')->prefix('admin')->group(function () {
        Route::get('/exams', [ExamManagementController::class, 'index']);
        Route::post('/exams', [ExamManagementController::class, 'store']);
        Route::put('/exams/{exam}', [ExamManagementController::class, 'update']);
        Route::delete('/exams/{exam}', [ExamManagementController::class, 'destroy']);
    });

    // BAC exam simulator
    Route::get('/exam-simulator', [ExamSimulatorController::class, 'index']);
    Route::get('/exam-simulator/{mockExam}', [ExamSimulatorController::class, 'show']);
    Route::post('/exam-simulator/{mockExam}/start', [ExamSimulatorController::class, 'start'])
        ->middleware('usage:exam_attempts_monthly');
    Route::post('/exam-attempts/{attempt}/answers', [ExamSimulatorController::class, 'saveAnswer']);
    Route::post('/exam-attempts/{attempt}/submit', [ExamSimulatorController::class, 'submit']);
    Route::post('/exam-attempts/{attempt}/replay', [ExamSimulatorController::class, 'replay']);
    Route::get('/exam-attempts/history', [ExamSimulatorController::class, 'history']);
    Route::get('/exam-attempts/{attempt}', [ExamSimulatorController::class, 'showAttempt']);
    Route::get('/exam-attempts/{attempt}/report', [ExamSimulatorController::class, 'report']);

    // Leaderboard
    Route::get('/leaderboard', [LeaderboardController::class, 'index']);

    // Onboarding
    Route::post('/onboarding/profile', [OnboardingController::class, 'saveProfile']);
    Route::post('/onboarding/schedule', [OnboardingController::class, 'saveSchedule']);
    Route::post('/onboarding/levels', [OnboardingController::class, 'saveLevels']);
    Route::post('/onboarding/analyze', [OnboardingController::class, 'analyze']);
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete']);

    // Parent portal
    Route::middleware(['permission:parent-dashboard.view', 'subscription:famille'])->group(function () {
        Route::get('/parent/dashboard', [ParentDashboardController::class, 'show']);
        Route::patch('/parent/students/{student}/goals', [ParentDashboardController::class, 'updateGoals']);
    });
});
