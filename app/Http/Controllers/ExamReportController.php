<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ExamReportController extends Controller
{
    public function download(int $attemptId): Response
    {
        $user = auth()->user();
        $student = $user?->student;

        $attempt = ExamAttempt::query()
            ->with(['exam.subject', 'mockExam.subject', 'answers.question.part', 'examAnswers', 'student.user', 'user'])
            ->where(function ($query) use ($user, $student) {
                $query->where('user_id', $user->id);

                if ($student) {
                    $query->orWhere('student_id', $student->id);
                }
            })
            ->findOrFail($attemptId);

        $exam = $attempt->exam ?? $attempt->mockExam;
        $answers = $attempt->exam_id
            ? $attempt->examAnswers->sortBy('question_number')->values()
            : $attempt->answers->sortBy(fn ($answer) => $answer->question?->question_number)->values();
        $timeByPart = $answers
            ->groupBy(fn ($answer) => $answer->question?->part?->part_number ?? $answer->part_number)
            ->map(fn ($group) => $group->sum('time_spent_seconds'));
        $history = ExamAttempt::query()
            ->where($attempt->exam_id ? 'user_id' : 'student_id', $attempt->exam_id ? $attempt->user_id : $attempt->student_id)
            ->where($attempt->exam_id ? 'exam_id' : 'mock_exam_id', $attempt->exam_id ? $attempt->exam_id : $attempt->mock_exam_id)
            ->whereNotNull('submitted_at')
            ->orderBy('attempt_number')
            ->get();

        $pdf = Pdf::loadView('pdf.exam-report', [
            'attempt' => $attempt,
            'exam' => $exam,
            'student' => $attempt->student ?? $attempt->user,
            'answers' => $answers,
            'time_by_part' => $timeByPart,
            'total_time' => $attempt->time_spent_seconds,
            'history' => $history,
        ]);
        $pdf->setPaper('A4', 'portrait');

        $subject = str($exam?->subject?->slug ?? $exam?->subject?->name ?? 'bac')->slug();
        $year = $exam?->exam_year ?? now()->year;
        $filename = "rapport-bac-{$subject}-{$year}-tentative{$attempt->attempt_number}.pdf";

        return $pdf->download($filename);
    }
}
