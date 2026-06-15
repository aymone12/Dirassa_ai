<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Services\ExamAccessService;
use App\Services\ExamGradingService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ExamSimulatorController extends Controller
{
    public function index(ExamAccessService $access): Response
    {
        $student = $this->currentStudent();
        $userId = (int) auth()->id();

        return Inertia::render('App/ExamSimulator/Index', [
            'exams' => $this->officialExamGroups($access, $student, $userId),
            'my_attempts' => $this->recentOfficialAttempts($access, $student, $userId),
            'examProfile' => $access->profile($student),
        ]);
    }

    private function currentStudent(): Student
    {
        $student = auth()->user()?->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $student;
    }

    private function officialExamGroups(ExamAccessService $access, Student $student, int $userId)
    {
        $query = Exam::active()
            ->with([
                'subject',
                'attempts' => fn ($query) => $query->forUser($userId)->latest(),
            ]);
        $access->applyExamScope($query, $student);

        return $query
            ->orderBy('subject_id')
            ->orderByDesc('exam_year')
            ->get()
            ->map(fn (Exam $exam) => $this->examPayload($exam))
            ->groupBy('subject')
            ->map(fn ($subjectExams) => $subjectExams->groupBy('year'));
    }

    private function recentOfficialAttempts(ExamAccessService $access, Student $student, int $userId)
    {
        return ExamAttempt::query()
            ->with('exam.subject')
            ->forUser($userId)
            ->whereNotNull('exam_id')
            ->whereHas('exam', fn ($query) => $access->applyExamScope($query, $student))
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (ExamAttempt $attempt) => $this->attemptSummary($attempt));
    }

    public function start(Request $request, ExamAccessService $access): Response|RedirectResponse
    {
        $validated = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
        ]);

        $user = $request->user();
        $student = $user->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');
        $exam = Exam::active()->with('subject')->findOrFail($validated['exam_id']);
        abort_unless($access->canAccessExam($student, $exam), 403);

        if (! $this->hasExamPdf($exam)) {
            return back()->withErrors([
                'exam_id' => 'Le PDF officiel de cet examen sera bientôt disponible.',
            ]);
        }

        $attempt = ExamAttempt::query()
            ->forUser($user->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'in_progress')
            ->first();

        if (! $attempt) {
            $attempt = ExamAttempt::create([
                'user_id' => $user->id,
                'student_id' => $user->student?->id,
                'exam_id' => $exam->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'attempt_number' => ExamAttempt::query()
                    ->forUser($user->id)
                    ->where('exam_id', $exam->id)
                    ->count() + 1,
            ]);
        }

        return Inertia::render('App/ExamSimulator/Session', [
            'attempt' => $this->attemptPayload($attempt->load('exam.subject', 'examAnswers')),
            'exam_url' => $this->examUrl($exam),
            'time_limit_seconds' => (($exam->duration_minutes ?? 180) * 60),
            'questions' => $this->defaultQuestionSlots(),
        ]);
    }

    public function saveAnswer(Request $request, ExamGradingService $grading, ExamAccessService $access): JsonResponse
    {
        $validated = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'question_label' => ['required', 'string', 'max:50'],
            'answer_text' => ['nullable', 'string'],
            'part_number' => ['required', 'integer', 'min:1', 'max:3'],
            'time_spent_seconds' => ['required', 'integer', 'min:0'],
            'max_points' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'flagged_for_review' => ['nullable', 'boolean'],
        ]);

        $attempt = $this->officialAttemptForUser($validated['attempt_id'], $request->user()->id)->load('exam.subject');
        abort_unless($attempt->exam && $access->canAccessExam($request->user()->student, $attempt->exam), 403);

        $attempt->examAnswers()->updateOrCreate(
            ['question_label' => $validated['question_label']],
            [
                'question_number' => $this->questionNumber($validated['question_label']),
                'part_number' => $validated['part_number'],
                'answer_text' => $validated['answer_text'] ?? '',
                'time_spent_seconds' => $validated['time_spent_seconds'],
                'max_points' => $validated['max_points'] ?? null,
                'flagged_for_review' => $validated['flagged_for_review'] ?? false,
            ],
        );

        $grading->calculateStats($attempt);

        return response()->json(['saved' => true]);
    }

    public function submit(Request $request, ExamGradingService $grading, ExamAccessService $access): Response
    {
        $validated = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'violations_count' => ['nullable', 'integer', 'min:0'],
        ]);

        $attempt = $this->officialAttemptForUser($validated['attempt_id'], $request->user()->id)->load('exam.subject');
        abort_unless($attempt->exam && $access->canAccessExam($request->user()->student, $attempt->exam), 403);
        abort_unless($attempt->status === 'in_progress', 422, 'Cette tentative est déjà soumise.');

        $attempt->update([
            'status' => 'submitted',
            'submitted_at' => now(),
            'violations_count' => $validated['violations_count'] ?? $attempt->violations_count,
        ]);

        $graded = $grading->autoGrade($attempt);

        return Inertia::render('App/ExamSimulator/Results', [
            'attempt' => $this->attemptPayload($graded->load('exam.subject', 'examAnswers')),
            'history' => $this->historyForAttempt($graded),
        ]);
    }

    public function results(int $attemptId, ExamAccessService $access): Response
    {
        $attempt = $this->officialAttemptForUser($attemptId, auth()->id())
            ->load('exam.subject', 'examAnswers');
        abort_unless($attempt->exam && $access->canAccessExam(auth()->user()->student, $attempt->exam), 403);

        return Inertia::render('App/ExamSimulator/Results', [
            'attempt' => $this->attemptPayload($attempt),
            'history' => $this->historyForAttempt($attempt),
        ]);
    }

    public function history(ExamAccessService $access): Response
    {
        $student = auth()->user()?->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        $attempts = ExamAttempt::query()
            ->with('exam.subject')
            ->forUser(auth()->id())
            ->whereNotNull('exam_id')
            ->whereHas('exam', fn ($query) => $access->applyExamScope($query, $student))
            ->latest()
            ->get()
            ->map(fn (ExamAttempt $attempt) => $this->attemptSummary($attempt))
            ->groupBy(fn (array $attempt) => $attempt['exam']['title'] ?? 'Examen');

        return Inertia::render('App/ExamSimulator/History', [
            'attempts' => $attempts,
        ]);
    }

    private function officialAttemptForUser(int $attemptId, int $userId): ExamAttempt
    {
        return ExamAttempt::query()
            ->whereKey($attemptId)
            ->forUser($userId)
            ->whereNotNull('exam_id')
            ->firstOrFail();
    }

    private function examUrl(Exam $exam): ?string
    {
        if ($exam->file_path) {
            /** @var FilesystemAdapter $privateDisk */
            $privateDisk = Storage::disk('private');

            if ($privateDisk->exists($exam->file_path)) {
                return $privateDisk->temporaryUrl($exam->file_path, now()->addMinutes(180));
            }
        }

        return $this->publicExamUrlExists($exam->pdf_url) ? $exam->pdf_url : null;
    }

    private function hasExamPdf(Exam $exam): bool
    {
        if ($exam->file_path) {
            /** @var FilesystemAdapter $privateDisk */
            $privateDisk = Storage::disk('private');

            if ($privateDisk->exists($exam->file_path)) {
                return true;
            }
        }

        return $this->publicExamUrlExists($exam->pdf_url);
    }

    private function publicExamUrlExists(?string $url): bool
    {
        if (! filled($url)) {
            return false;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return true;
        }

        return file_exists(public_path(ltrim($url, '/')));
    }

    private function questionNumber(string $label): int
    {
        preg_match('/\d+/', $label, $matches);

        return (int) ($matches[0] ?? 0);
    }

    private function examPayload(Exam $exam): array
    {
        $attempts = $exam->attempts
            ->map(fn (ExamAttempt $attempt) => $this->attemptSummary($attempt))
            ->values();
        $lastAttempt = $attempts->first();

        return [
            'id' => $exam->id,
            'title' => $exam->title,
            'display_title' => $exam->title,
            'description' => $exam->description,
            'subject' => $exam->subject?->name ?? 'Autres',
            'subject_slug' => $exam->subject?->slug,
            'year' => $exam->exam_year,
            'session' => $exam->session ?? 'normale',
            'exam_url' => $this->examUrl($exam),
            'correction_url' => $this->publicExamUrlExists($exam->correction_pdf_url) ? $exam->correction_pdf_url : null,
            'has_pdf' => $this->hasExamPdf($exam),
            'is_available' => $this->hasExamPdf($exam),
            'academic_level' => $exam->academic_level,
            'track' => $exam->track,
            'exam_type' => $exam->exam_type,
            'attempts' => $attempts,
            'last_attempt' => $lastAttempt,
            'status' => $lastAttempt['status'] ?? 'not_attempted',
        ];
    }

    private function attemptPayload(ExamAttempt $attempt): array
    {
        return [
            ...$this->attemptSummary($attempt),
            'exam_answers' => $attempt->examAnswers
                ->map(fn ($answer) => [
                    'id' => $answer->id,
                    'question_label' => $answer->question_label,
                    'question_number' => $answer->question_number,
                    'part_number' => $answer->part_number,
                    'answer_text' => $answer->answer_text,
                    'points_awarded' => $answer->points_awarded,
                    'max_points' => $answer->max_points,
                    'flagged_for_review' => $answer->flagged_for_review,
                    'time_spent_seconds' => $answer->time_spent_seconds,
                ])
                ->values(),
            'score_breakdown' => $attempt->score_breakdown ?? [],
            'violations_count' => $attempt->violations_count,
        ];
    }

    private function attemptSummary(ExamAttempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'attempt_number' => $attempt->attempt_number,
            'status' => $attempt->status,
            'score_on20' => $attempt->score_on20,
            'total_score' => $attempt->total_score,
            'auto_score' => $attempt->auto_score,
            'manual_score' => $attempt->manual_score,
            'needs_review' => $attempt->needs_review,
            'duration_formatted' => $attempt->duration_formatted,
            'time_spent_seconds' => $attempt->time_spent_seconds,
            'submitted_at' => $attempt->submitted_at?->format('d/m/Y H:i'),
            'created_at' => $attempt->created_at?->format('d/m/Y H:i'),
            'exam' => $attempt->exam ? [
                'id' => $attempt->exam->id,
                'title' => $attempt->exam->title,
                'year' => $attempt->exam->exam_year,
                'session' => $attempt->exam->session,
                'subject' => $attempt->exam->subject?->name,
            ] : null,
        ];
    }

    private function historyForAttempt(ExamAttempt $attempt)
    {
        return ExamAttempt::query()
            ->with('exam.subject')
            ->forUser($attempt->user_id)
            ->where('exam_id', $attempt->exam_id)
            ->whereNotNull('submitted_at')
            ->orderBy('attempt_number')
            ->get()
            ->map(fn (ExamAttempt $historyAttempt) => $this->attemptSummary($historyAttempt));
    }

    private function defaultQuestionSlots(): array
    {
        return collect([
            [1, 'Q1.a', 2], [1, 'Q1.b', 2], [1, 'Q1.c', 3], [1, 'Q1.d', 3],
            [2, 'Q2.a', 2], [2, 'Q2.b', 2], [2, 'Q2.c', 3], [2, 'Q2.d', 3],
            [3, 'Q3.a', 2], [3, 'Q3.b', 2], [3, 'Q3.c', 3], [3, 'Q3.d', 3],
        ])->map(fn ($slot, $index) => [
            'id' => $index + 1,
            'part_number' => $slot[0],
            'label' => $slot[1],
            'points' => $slot[2],
        ])->all();
    }
}
