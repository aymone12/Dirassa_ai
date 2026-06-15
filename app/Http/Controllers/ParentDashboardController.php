<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\ParentDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ParentDashboardController extends Controller
{
    public function index(Request $request, ParentDashboardService $dashboard): Response
    {
        return Inertia::render('Parent/Dashboard', [
            'parentDashboard' => $dashboard->dashboardFor($request->user(), $request->integer('student_id') ?: null),
        ]);
    }

    public function show(Request $request, ParentDashboardService $dashboard): JsonResponse
    {
        return response()->json([
            'data' => $dashboard->dashboardFor($request->user(), $request->integer('student_id') ?: null),
        ]);
    }

    public function updateGoals(Request $request, Student $student, ParentDashboardService $dashboard): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'weekly_study_minutes' => ['required', 'integer', 'min:0', 'max:3000'],
            'minimum_average_score' => ['required', 'integer', 'min:0', 'max:20'],
            'weekly_exercises_target' => ['required', 'integer', 'min:0', 'max:300'],
            'alert_on_inactivity' => ['nullable', 'boolean'],
            'subject_targets' => ['nullable', 'array'],
        ]);

        $goal = $dashboard->updateGoals($request->user(), $student, $validated);

        if ($request->expectsJson()) {
            return response()->json(['data' => $goal, 'message' => 'Objectifs mis à jour.']);
        }

        return back()->with('status', 'Objectifs mis à jour.');
    }
}
