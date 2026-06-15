<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LeaderboardService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    use ApiResponse;

    public function index(Request $request, LeaderboardService $leaderboard): JsonResponse
    {
        $student    = auth()->user()->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $this->success($leaderboard->getLeaderboard(
            $student,
            $request->input('period', 'semaine'),
            $request->input('city'),
            $request->input('subject', 'Global'),
        ));
    }
}
