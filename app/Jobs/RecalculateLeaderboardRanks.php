<?php

namespace App\Jobs;

use App\Services\LeaderboardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateLeaderboardRanks implements ShouldQueue
{
    use Queueable;

    public function handle(LeaderboardService $leaderboard): void
    {
        $leaderboard->recalculateRanks();
    }
}
