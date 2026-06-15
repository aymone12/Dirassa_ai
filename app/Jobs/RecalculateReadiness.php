<?php

namespace App\Jobs;

use App\Models\Student;
use App\Services\ReadinessService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateReadiness implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $studentId)
    {
    }

    public function handle(ReadinessService $readiness): void
    {
        $readiness->recalculate(Student::findOrFail($this->studentId));
    }
}
