<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamNationalBenchmark;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Services\ExamAccessService;
use App\Services\ExamSimulatorService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExamSimulatorController extends Controller
{
    use ApiResponse;

    public function index(Request $request, ExamAccessService $access): JsonResponse
    {
        $student = $request->user()->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        $query = MockExam::query()
            ->with('subject')
            ->withCount(['attempts' => fn ($query) => $query->where('student_id', $student?->id)])
            ->where('is_published', true)
            ->whereHas('subject', fn ($query) => $query->where('is_active', true))
            ->orderBy('subject_id');
        $access->applyMockExamScope($query, $student);

        $exams = $query->get()
            ->map(fn (MockExam $exam) => $this->examSummary($exam, $student->id));

        return $this->success([
            'profile' => $access->profile($student),
            'exams' => $exams,
        ]);
    }

    public function show(Request $request, MockExam $mockExam, ExamAccessService $access): JsonResponse
    {
        $mockExam->load('subject', 'parts.questions');
        $student = $this->studentOrFail($request);
        abort_unless($access->canAccessMockExam($student, $mockExam), 403);

        return $this->success($this->examPayload($mockExam));
    }

    public function start(Request $request, MockExam $mockExam, ExamSimulatorService $service, ExamAccessService $access): JsonResponse
    {
        $student = $this->studentOrFail($request);
        $mockExam->load('subject');
        abort_unless($access->canAccessMockExam($student, $mockExam), 403);
        $attempt = $service->startAttempt($student, $mockExam->load('parts.questions'));

        return $this->success($this->attemptPayload($attempt), 'Examen démarré.');
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt, ExamSimulatorService $service): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:mock_exam_questions,id'],
            'answer' => ['nullable', 'string', 'max:5000'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $question = MockExamQuestion::findOrFail($validated['question_id']);
        $answer = $service->saveAnswer(
            $attempt,
            $question,
            $validated['answer'] ?? '',
            $validated['time_spent_seconds'] ?? 0,
        );

        return $this->success($answer, 'Réponse sauvegardée.');
    }

    public function submit(Request $request, ExamAttempt $attempt, ExamSimulatorService $service): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);

        $graded = $service->submitAttempt($attempt);

        return $this->success($this->resultPayload($graded), 'Examen soumis avec succès.');
    }

    public function showAttempt(Request $request, ExamAttempt $attempt, ExamAccessService $access): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);
        $attempt->loadMissing('mockExam.subject');
        abort_unless($attempt->mockExam && $access->canAccessMockExam($this->studentOrFail($request), $attempt->mockExam), 403);

        return $this->success($this->resultPayload($attempt->load('mockExam.subject', 'answers.question.part', 'competencyScores')));
    }

    public function replay(Request $request, ExamAttempt $attempt, ExamSimulatorService $service, ExamAccessService $access): JsonResponse
    {
        $this->authorizeAttempt($request, $attempt);
        $attempt->loadMissing('mockExam.subject');
        abort_unless($attempt->mockExam && $access->canAccessMockExam($this->studentOrFail($request), $attempt->mockExam), 403);

        return $this->success($this->attemptPayload($service->replayAttempt($attempt)), 'Nouvelle tentative créée.');
    }

    public function report(Request $request, ExamAttempt $attempt, ExamAccessService $access)
    {
        $this->authorizeAttempt($request, $attempt);
        $attempt->loadMissing('mockExam.subject');
        abort_unless($attempt->mockExam && $access->canAccessMockExam($this->studentOrFail($request), $attempt->mockExam), 403);

        abort_unless($attempt->report_pdf_path && Storage::disk('local')->exists($attempt->report_pdf_path), 404);

        return response()->download(
            Storage::disk('local')->path($attempt->report_pdf_path),
            "rapport-bac-attempt-{$attempt->id}.pdf",
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function history(Request $request, ExamAccessService $access): JsonResponse
    {
        $student = $this->studentOrFail($request);

        $history = ExamAttempt::query()
            ->with('mockExam.subject')
            ->where('student_id', $student->id)
            ->whereHas('mockExam', fn ($query) => $access->applyMockExamScope($query, $student))
            ->whereNotNull('score_out_of_20')
            ->orderByDesc('submitted_at')
            ->limit(20)
            ->get()
            ->map(fn (ExamAttempt $attempt) => [
                'id' => $attempt->id,
                'exam_title' => $attempt->mockExam->title,
                'attempt_number' => $attempt->attempt_number,
                'score_out_of_20' => $attempt->score_out_of_20,
                'status' => $attempt->status,
                'submitted_at' => $attempt->submitted_at?->format('d/m/Y H:i'),
            ]);

        return $this->success($history);
    }

    private function examSummary(MockExam $exam, ?int $studentId): array
    {
        $bestScore = $studentId
            ? ExamAttempt::query()->where('student_id', $studentId)->where('mock_exam_id', $exam->id)->max('score_out_of_20')
            : null;

        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'description' => $exam->description,
            'subject' => $exam->subject?->name,
            'duration_seconds' => $exam->duration_seconds,
            'total_points' => $exam->total_points,
            'attempts_count' => $exam->attempts_count,
            'best_score' => $bestScore,
            'is_premium' => $exam->is_premium,
        ];
    }

    private function examPayload(MockExam $exam): array
    {
        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'description' => $exam->description,
            'duration_seconds' => $exam->duration_seconds,
            'total_points' => $exam->total_points,
            'subject' => $exam->subject?->name,
            'parts' => $exam->parts->map(fn ($part) => [
                'id' => $part->id,
                'part_number' => $part->part_number,
                'title' => $part->title,
                'instructions' => $part->instructions,
                'points_max' => $part->points_max,
                'questions' => $part->questions->map(fn ($question) => [
                    'id' => $question->id,
                    'question_number' => $question->question_number,
                    'type' => $question->type,
                    'question' => $question->question,
                    'options' => $question->options,
                    'competency' => $question->competency,
                    'points' => $question->points,
                    'auto_gradable' => $question->auto_gradable,
                ]),
            ]),
        ];
    }

    private function attemptPayload(ExamAttempt $attempt): array
    {
        $attempt->loadMissing('mockExam.subject', 'mockExam.parts.questions', 'answers');

        return [
            'attempt' => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'expires_at' => $attempt->expires_at?->toIso8601String(),
                'answers' => $attempt->answers->mapWithKeys(fn ($answer) => [
                    $answer->mock_exam_question_id => [
                        'answer' => $answer->answer_text,
                        'time_spent_seconds' => $answer->time_spent_seconds,
                    ],
                ]),
            ],
            'exam' => $this->examPayload($attempt->mockExam),
        ];
    }

    private function resultPayload(ExamAttempt $attempt): array
    {
        $attempt->loadMissing('mockExam.subject', 'answers.question.part', 'competencyScores');
        $benchmarks = ExamNationalBenchmark::query()
            ->where('subject_id', $attempt->mockExam->subject_id)
            ->get()
            ->keyBy('competency');

        return [
            'attempt' => [
                'id' => $attempt->id,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'score_out_of_20' => $attempt->score_out_of_20,
                'time_spent_seconds' => $attempt->time_spent_seconds,
                'manual_score_pending' => $attempt->manual_score_pending,
                'report_url' => url("/simulateur/rapport/{$attempt->id}"),
            ],
            'exam' => [
                'id' => $attempt->mockExam->id,
                'title' => $attempt->mockExam->title,
                'subject' => $attempt->mockExam->subject?->name,
            ],
            'competencies' => $attempt->competencyScores->map(fn ($score) => [
                'competency' => $score->competency,
                'score' => $score->score,
                'max_score' => $score->max_score,
                'time_spent_seconds' => $score->time_spent_seconds,
                'national_avg_score' => $benchmarks->get($score->competency)?->national_avg_score,
            ]),
            'answers' => $attempt->answers->map(fn ($answer) => [
                'id' => $answer->id,
                'question_number' => $answer->question->question_number,
                'competency' => $answer->question->competency,
                'points_awarded' => $answer->points_awarded,
                'points' => $answer->question->points,
                'time_spent_seconds' => $answer->time_spent_seconds,
                'needs_manual_review' => $answer->needs_manual_review,
            ]),
        ];
    }

    private function studentOrFail(Request $request)
    {
        $student = $request->user()->student;

        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $student;
    }

    private function authorizeAttempt(Request $request, ExamAttempt $attempt): void
    {
        abort_unless($request->user()->student?->id === $attempt->student_id, 403);
    }
}
