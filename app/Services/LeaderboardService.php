<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentPoint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class LeaderboardService
{
    public function __construct(private readonly AnalyticsCacheService $cache)
    {
    }

    public function getLeaderboard(?Student $currentStudent, string $period = 'semaine', ?string $city = null, string $subject = 'Global'): array
    {
        $cacheKey = 'leaderboard:' . $this->cache->leaderboardVersion() . ':' . md5(json_encode([$period, $city, $subject, $currentStudent?->id]));

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($currentStudent, $period, $city, $subject) {
            $from = $this->periodStart($period);
            $pointRows = \App\Models\StudentPointEvent::query()
                ->where('occurred_at', '>=', $from)
                ->when($subject !== 'Global', fn ($query) => $query->where('metadata->subject', $subject))
                ->selectRaw('student_id, SUM(points) as period_points')
                ->groupBy('student_id')
                ->orderByDesc('period_points')
                ->limit(100)
                ->get();

            $studentsById = Student::query()
                ->with('points')
                ->whereIn('id', $pointRows->pluck('student_id'))
                ->when($city, fn ($query) => $query->where('city', $city))
                ->get()
                ->keyBy('id');

            $rows = $pointRows
                ->map(function ($row) use ($studentsById) {
                    $student = $studentsById->get($row->student_id);

                    if ($student) {
                        $student->period_points = (int) $row->period_points;
                    }

                    return $student;
                })
                ->filter()
                ->values();

            $students = $rows->values()->map(function (Student $student, int $index) use ($currentStudent) {
                $score = $this->scoreForStudent($student);
                $points = (int) $student->period_points;
                $exerciseCount = $student->results()->count();

                return [
                    'rank' => $index + 1,
                    'name' => $student->full_name,
                    'initials' => collect(explode(' ', $student->full_name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode(''),
                    'city' => $student->city ?? 'Non renseignée',
                    'score' => $score,
                    'exercises' => $exerciseCount,
                    'streak' => $student->points?->streak_days ?? 0,
                    'points' => $points,
                    'subject' => 'Global',
                    'periods' => ['semaine', 'mois', 'tout'],
                    'progression' => "+{$points} pts",
                    'isCurrent' => $currentStudent?->id === $student->id,
                ];
            })->all();

            $currentRank = collect($students)->firstWhere('isCurrent', true)['rank'] ?? null;

            return [
                'loading' => false,
                'error' => null,
                'currentRank' => $currentRank,
                'students' => $students,
            ];
        });
    }

    public function recalculateRanks(): void
    {
        StudentPoint::query()->orderByDesc('total_points')->get()->values()
            ->each(fn (StudentPoint $points, int $index) => $points->update(['rank_global' => $index + 1]));
    }

    private function periodStart(string $period): Carbon
    {
        return match ($period) {
            'mois' => Carbon::now()->startOfMonth(),
            'tout' => Carbon::create(1970, 1, 1),
            default => Carbon::now()->startOfWeek(),
        };
    }

    private function scoreForStudent(Student $student): float
    {
        $exerciseScore = $student->results()
            ->with('exercise')
            ->get()
            ->avg(fn ($result) => $result->exercise ? ($result->points_earned / max(1, $result->exercise->points)) * 20 : 0);
        $examScore = $student->examAttempts()->whereNotNull('score_out_of_20')->avg('score_out_of_20');

        return round(collect([$exerciseScore, $examScore])->filter(fn ($value) => $value !== null)->avg() ?? 0, 1);
    }
}
