<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Facades\Cache;

class AnalyticsCacheService
{
    public function invalidateStudent(Student $student): void
    {
        Cache::forget("dashboard:student:{$student->id}");
        $this->bumpLeaderboardVersion();
    }

    public function leaderboardVersion(): int
    {
        return (int) Cache::get('leaderboard:version', 1);
    }

    public function bumpLeaderboardVersion(): void
    {
        Cache::add('leaderboard:version', 1);
        Cache::increment('leaderboard:version');
    }
}
