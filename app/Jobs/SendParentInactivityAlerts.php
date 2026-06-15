<?php

namespace App\Jobs;

use App\Mail\ParentWeeklySummaryMail;
use App\Models\ParentStudyGoal;
use App\Models\StudentActivityEvent;
use App\Services\ParentDashboardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendParentInactivityAlerts implements ShouldQueue
{
    use Queueable;

    public function handle(ParentDashboardService $dashboard): void
    {
        ParentStudyGoal::query()
            ->with(['parent', 'student'])
            ->where('alert_on_inactivity', true)
            ->chunkById(100, function ($goals) use ($dashboard) {
                foreach ($goals as $goal) {
                    if (! $goal->parent?->hasActiveSubscription('famille')) {
                        continue;
                    }

                    $lastActivity = StudentActivityEvent::where('student_id', $goal->student_id)->max('occurred_at');
                    $isInactive = ! $lastActivity || Carbon::parse($lastActivity)->lt(now()->subHours(48));

                    if (! $isInactive) {
                        continue;
                    }

                    Mail::to($goal->parent->email)->send(new ParentWeeklySummaryMail(
                        $goal->parent,
                        $goal->student,
                        $dashboard->metricsFor($goal->student),
                        'inactive',
                    ));
                }
            });
    }
}
