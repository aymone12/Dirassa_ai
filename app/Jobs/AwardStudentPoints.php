<?php

namespace App\Jobs;

use App\Models\Student;
use App\Services\StudentPointsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;

class AwardStudentPoints implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $studentId,
        public string $eventType,
        public int $points,
        public ?string $sourceType = null,
        public ?int $sourceId = null,
        public array $metadata = [],
    ) {
    }

    public function handle(StudentPointsService $pointsService): void
    {
        $student = Student::findOrFail($this->studentId);
        $source = $this->sourceType && $this->sourceId
            ? $this->sourceType::find($this->sourceId)
            : null;

        $pointsService->award(
            $student,
            $this->eventType,
            $this->points,
            $source instanceof Model ? $source : null,
            $this->metadata,
        );
    }
}
