<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamNationalBenchmark;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ExamReportPdfService
{
    public function generate(ExamAttempt $attempt): string
    {
        $attempt->loadMissing('student.user', 'mockExam.subject', 'answers.question.part', 'competencyScores');
        $benchmarks = ExamNationalBenchmark::query()
            ->where('subject_id', $attempt->mockExam->subject_id)
            ->get()
            ->keyBy('competency');

        $history = ExamAttempt::query()
            ->where('student_id', $attempt->student_id)
            ->where('mock_exam_id', $attempt->mock_exam_id)
            ->whereNotNull('score_out_of_20')
            ->orderByDesc('attempt_number')
            ->limit(5)
            ->get()
            ->reverse()
            ->values();

        $pdf = Pdf::loadView('reports.exam_attempt', [
            'attempt' => $attempt,
            'benchmarks' => $benchmarks,
            'history' => $history,
        ])->setPaper('a4');

        $path = "exam-reports/attempt-{$attempt->id}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }
}
