<?php

namespace App\Jobs;

use App\Mail\ParentWeeklySummaryMail;
use App\Models\User;
use App\Services\ParentDashboardService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendParentWeeklySummary implements ShouldQueue
{
    use Queueable;

    public function handle(ParentDashboardService $dashboard): void
    {
        User::role('parent')
            ->where('subscription_plan', 'famille')
            ->where('subscription_status', 'active')
            ->with('parentStudents')
            ->chunkById(50, function ($parents) use ($dashboard) {
                foreach ($parents as $parent) {
                    foreach ($parent->parentStudents as $student) {
                        $summary = $dashboard->metricsFor($student);
                        Mail::to($parent->email)->send(new ParentWeeklySummaryMail($parent, $student, $summary));
                    }
                }
            });
    }
}
