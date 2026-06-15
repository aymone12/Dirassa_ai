<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardAnalyticsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use ApiResponse;

    public function stats(DashboardAnalyticsService $analytics): JsonResponse
    {
        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        return $this->success($analytics->forStudent($student));
    }
}
