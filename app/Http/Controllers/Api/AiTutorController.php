<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiTutorProgress;
use App\Models\HomeworkQuestion;
use App\Models\PlannerQuizAttempt;
use App\Models\Student;
use App\Models\StudentLearningSession;
use App\Services\BluesMindService;
use App\Services\StudentActivityService;
use App\Services\StudentPointsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AiTutorController extends Controller
{
    use ApiResponse;

    public function store(Request $request, BluesMindService $ai, StudentActivityService $activity, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:3000'],
            'subject_en' => ['required', 'string', 'max:120'],
            'chapter' => ['nullable', 'string', 'max:160'],
            'current_session' => ['nullable', 'integer', 'between:1,5'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:3000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:txt,md,csv,pdf,jpg,jpeg,png,webp,doc,docx'],
            'student_year' => ['nullable', 'integer', 'in:1,2'],
            'student_track' => ['nullable', 'string', 'max:80'],
        ]);

        $student = $request->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $subjects = $this->subjectsFor($student);

        if (! $this->profileMatchesRequest($student, $validated, $subjects)) {
            return $this->error($this->unavailableSubjectMessage($subjects), 422);
        }

        $subject = collect($subjects)->firstWhere('en', $validated['subject_en']);

        if (! $subject) {
            return $this->error($this->unavailableSubjectMessage($subjects), 422);
        }

        $requestedSubject = $this->requestedSubjectFromMessage($validated['message']);

        if ($requestedSubject && ! $this->subjectIsAllowed($requestedSubject, $subjects)) {
            return $this->error($this->unavailableSubjectMessage($subjects), 422);
        }

        $attachment = $this->attachmentPayload($request);

        $progress = $this->progressFor($student, $subject['en']);
        $this->applyProgressHints($progress, $validated['message'], $validated);
        $progress->save();

        $history = [
            ...$this->persistedHistory($student->id, $subject['en']),
            ...($validated['history'] ?? []),
        ];

        try {
            $answer = $ai->askTutor(
                $validated['message'],
                $subject,
                [
                    'bac_year' => $student->bac_year,
                    'track' => $student->track,
                    'available_subjects' => $subjects,
                ],
                $history,
                $this->progressPayload($progress, $student->id),
                $attachment['prompt'] ?? null,
            );
        } catch (Throwable) {
            return $this->error('Tuteur IA indisponible. Réessaie dans quelques instants.', 503);
        }

        $answer = $this->plainTutorText($answer);

        $question = HomeworkQuestion::create([
            'student_id' => $student->id,
            'subject' => $subject['en'],
            'level' => $student->level,
            'question' => $validated['message'],
            'attachment_path' => $attachment['path'] ?? null,
            'attachment_name' => $attachment['name'] ?? null,
            'attachment_mime' => $attachment['mime'] ?? null,
            'attachment_excerpt' => $attachment['excerpt'] ?? null,
            'ai_response' => $answer,
        ] + $this->homeworkCorrectionColumns($attachment));

        $eventType = $attachment ? 'homework_submitted' : 'homework_ai_asked';
        $activity->record($student, $eventType, $question, 0, [
            'subject' => $subject['en'],
            'mode' => 'ai_tutor',
            'correction_status' => $attachment['correction_status'] ?? null,
        ]);
        $points->award($student, $eventType, $attachment ? 30 : 8, $question, [
            'subject' => $subject['en'],
            'message' => $attachment ? 'Devoir manuscrit soumis.' : 'Session tuteur IA.',
        ]);

        $progress->forceFill([
            'last_summary' => $this->summaryFor($validated['message'], $answer, $progress),
            'last_interaction_at' => Carbon::now(),
        ])->save();

        return $this->success([
            'message' => $answer,
            'subject' => $subject,
            'question_id' => $question->id,
            'progress' => $this->progressPayload($progress, $student->id),
            'attachment' => $attachment ? [
                'name' => $attachment['name'] ?? null,
                'mime' => $attachment['mime'] ?? null,
                'has_excerpt' => ! empty($attachment['excerpt']),
            ] : null,
        ], 'Réponse générée avec succès.', 201);
    }

    private function attachmentPayload(Request $request): ?array
    {
        if (! $request->hasFile('attachment')) {
            return null;
        }

        $file = $request->file('attachment');
        $path = $file->store('homework-attachments', 'private');
        $mime = $file->getMimeType() ?: $file->getClientMimeType();
        $excerpt = $this->extractAttachmentExcerpt($path, $mime);
        $name = $file->getClientOriginalName();

        $prompt = "Student attached a homework file for correction.\n";
        $prompt .= "File name: {$name}\n";
        $prompt .= "File type: {$mime}\n";
        $prompt .= "Correction workflow: upload -> OCR extraction -> answer detection -> compare with solution -> feedback -> score.\n";
        $prompt .= "Return teacher feedback with: strengths, weaknesses, improvement tips, recommended exercises, and a score estimate if readable.\n";

        if ($excerpt) {
            $prompt .= "Readable file content excerpt:\n{$excerpt}\n";
        } else {
            $prompt .= "The file was stored, but handwriting OCR is not configured in this environment. Do not invent extracted answers. Tell the student the photo/PDF was received and ask for a clearer image or typed answer if correction cannot be completed.\n";
        }

        return [
            'path' => $path,
            'name' => $name,
            'mime' => $mime,
            'excerpt' => $excerpt,
            'correction_status' => $excerpt ? 'ocr_extracted' : 'pending_ocr_provider',
            'prompt' => $prompt,
        ];
    }

    private function homeworkCorrectionColumns(?array $attachment): array
    {
        if (! $attachment || ! Schema::hasColumn('homework_questions', 'correction_status')) {
            return [];
        }

        $columns = [
            'correction_status' => $attachment['correction_status'] ?? 'submitted',
        ];

        if (Schema::hasColumn('homework_questions', 'extracted_answer')) {
            $columns['extracted_answer'] = $attachment['excerpt'] ?? null;
        }

        if (Schema::hasColumn('homework_questions', 'correction_feedback')) {
            $columns['correction_feedback'] = [
                'pipeline' => ['photo_upload', 'ocr_extraction', 'answer_detection', 'comparison', 'feedback', 'score'],
                'strengths' => [],
                'weaknesses' => [],
                'improvement_tips' => [],
                'recommended_exercises' => [],
                'requires_ocr_provider' => empty($attachment['excerpt']),
            ];
        }

        return $columns;
    }

    private function extractAttachmentExcerpt(string $path, ?string $mime): ?string
    {
        if (! $mime || ! Str::contains($mime, ['text/', 'csv', 'json', 'xml', 'markdown'])) {
            return null;
        }

        $content = Storage::disk('private')->get($path);
        $content = trim(preg_replace('/[^\P{C}\r\n\t]+/u', '', $content) ?? '');

        return $content === '' ? null : mb_substr($content, 0, 4500);
    }

    private function subjectsFor(Student $student): array
    {
        if (is_array($student->selected_subjects) && count($student->selected_subjects) > 0) {
            return $student->selected_subjects;
        }

        $track = $student->bac_year === 1 ? 'regional' : ($student->track ?: 'sciences_physiques');

        return config("bac_subjects.tracks.{$track}.subjects", config('bac_subjects.tracks.sciences_physiques.subjects'));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<string, mixed>>  $subjects
     */
    private function profileMatchesRequest(Student $student, array $validated, array $subjects): bool
    {
        $requestedYear = isset($validated['student_year']) ? (int) $validated['student_year'] : (int) $student->bac_year;
        $requestedTrack = $validated['student_track'] ?? $student->track;

        if ($requestedYear !== (int) $student->bac_year) {
            return false;
        }

        if ($requestedYear === 1 && $requestedTrack !== 'regional') {
            return false;
        }

        if ($requestedYear === 2 && $requestedTrack !== $student->track) {
            return false;
        }

        $allowed = collect(config("bac_subjects.tracks.{$requestedTrack}.subjects", []))
            ->pluck('en')
            ->all();

        return collect($subjects)
            ->pluck('en')
            ->sort()
            ->values()
            ->all() === collect($allowed)->sort()->values()->all();
    }

    private function progressFor(Student $student, string $subject): AiTutorProgress
    {
        return AiTutorProgress::firstOrCreate(
            [
                'student_id' => $student->id,
                'subject' => $subject,
            ],
            [
                'completed_sessions' => [],
                'last_interaction_at' => Carbon::now(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function applyProgressHints(AiTutorProgress $progress, string $message, array $validated): void
    {
        $chapter = $validated['chapter'] ?? $this->chapterFromMessage($message);

        if ($chapter) {
            $progress->chapter = $chapter;
        }

        $session = $validated['current_session'] ?? $this->sessionFromMessage($message);

        if ($session) {
            $progress->current_session = min(5, max(1, (int) $session));
            $completed = collect($progress->completed_sessions ?? []);

            if ($progress->current_session > 1) {
                $completed = $completed->merge(range(1, $progress->current_session - 1));
            }

            $progress->completed_sessions = $completed
                ->map(fn ($item) => (int) $item)
                ->filter(fn (int $item) => $item >= 1 && $item <= 5)
                ->unique()
                ->sort()
                ->values()
                ->all();
        }

        if (! $progress->current_session && $progress->chapter) {
            $progress->current_session = 1;
        }

        $progress->last_interaction_at = Carbon::now();
    }

    private function chapterFromMessage(string $message): ?string
    {
        $normalized = mb_strtolower($message);

        return match (true) {
            str_contains($normalized, 'limits') || str_contains($normalized, 'continuity') || str_contains($normalized, 'limites') || str_contains($normalized, 'continuité') => 'Limits and Continuity',
            str_contains($normalized, 'differentiation') || str_contains($normalized, 'derivative') || str_contains($normalized, 'dériv') => 'Differentiation',
            str_contains($normalized, 'integral') || str_contains($normalized, 'intégr') => 'Integral Calculus',
            default => null,
        };
    }

    private function sessionFromMessage(string $message): ?int
    {
        if (preg_match('/session(?:s)?\s*(?:we\s*)?(?:stopped\s*at|completed|finish(?:ed)?|=|:)?\s*([1-5])/i', $message, $match)) {
            $session = (int) $match[1];

            return str_contains(mb_strtolower($message), 'completed') || str_contains(mb_strtolower($message), 'finished')
                ? min(5, $session + 1)
                : $session;
        }

        if (preg_match('/\b([1-5])\b/', $message, $match) && str_contains(mb_strtolower($message), 'session')) {
            return (int) $match[1];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function progressPayload(AiTutorProgress $progress, ?int $studentId = null): array
    {
        $queue = $studentId ? StudentLearningSession::query()
            ->where('student_id', $studentId)
            ->where('subject', $progress->subject)
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->get(['chapter', 'session_number', 'title', 'status'])
            ->map(fn (StudentLearningSession $session) => [
                'chapter' => $session->chapter,
                'session' => $session->session_number,
                'title' => $session->title,
                'status' => $session->status,
            ])
            ->all() : [];
        $quizScores = $studentId ? PlannerQuizAttempt::query()
            ->where('student_id', $studentId)
            ->where('subject', $this->plannerSubjectForTutorSubject($progress->subject))
            ->latest('completed_at')
            ->limit(6)
            ->get(['lesson_title', 'score_percentage'])
            ->map(fn (PlannerQuizAttempt $attempt) => [
                'lesson' => $attempt->lesson_title,
                'score' => $attempt->score_percentage,
            ])
            ->all() : [];
        $weakTopics = collect($quizScores)->where('score', '<', 70)->pluck('lesson')->values()->all();
        $strongTopics = collect($quizScores)->where('score', '>=', 85)->pluck('lesson')->values()->all();

        return [
            'subject' => $progress->subject,
            'chapter' => $progress->chapter,
            'current_session' => $progress->current_session,
            'completed_sessions' => $progress->completed_sessions ?? [],
            'last_summary' => $progress->last_summary,
            'last_interaction_at' => $progress->last_interaction_at?->toIso8601String(),
            'learning_queue' => $queue,
            'quiz_scores' => $quizScores,
            'weak_topics' => $weakTopics,
            'strong_topics' => $strongTopics,
        ];
    }

    private function plannerSubjectForTutorSubject(string $subject): string
    {
        return match ($subject) {
            'Mathematics' => 'Mathématiques',
            'Physics & Chemistry' => 'Physique-Chimie',
            'Life & Earth Sciences' => 'SVT',
            'Arabic Language & Literature' => 'Langue Arabe',
            'French' => 'Français',
            'History-Geography' => 'Histoire-Géographie',
            'English' => 'Anglais',
            'Philosophy' => 'Philosophie',
            default => $subject,
        };
    }

    private function requestedSubjectFromMessage(string $message): ?string
    {
        $normalized = Str::lower(Str::ascii($message));
        $aliases = [
            'Arabic Language & Literature' => ['arabic', 'arabe', 'langue arabe', 'adab', 'litterature arabe'],
            'Islamic Education' => ['islamic', 'education islamique', 'islamique', 'tarbiya islamia', 'التربية الاسلامية'],
            'French' => ['french', 'francais', 'français'],
            'History-Geography' => ['history', 'geography', 'histoire', 'geographie', 'géographie', 'histoire geo'],
            'Physics & Chemistry' => ['physics', 'chemistry', 'physique', 'chimie', 'pc'],
            'Mathematics' => ['math', 'mathematics', 'mathematiques', 'mathématiques'],
            'Life & Earth Sciences' => ['svt', 'life earth', 'sciences de la vie', 'sciences de la terre'],
            'Philosophy' => ['philosophy', 'philosophie', 'philo'],
            'English' => ['english', 'anglais'],
        ];

        foreach ($aliases as $subject => $terms) {
            foreach ($terms as $term) {
                if (str_contains($normalized, Str::lower(Str::ascii($term)))) {
                    return $subject;
                }
            }
        }

        return null;
    }

    private function subjectIsAllowed(string $subject, array $subjects): bool
    {
        return collect($subjects)->contains(fn (array $item) => ($item['en'] ?? null) === $subject);
    }

    private function plainTutorText(string $answer): string
    {
        $answer = str_replace(['**', '###', '##', '__'], '', $answer);
        $answer = preg_replace('/^\s*#+\s*/m', '', $answer) ?? $answer;
        $answer = preg_replace("/\n{3,}/", "\n\n", $answer) ?? $answer;

        return trim($answer);
    }

    private function summaryFor(string $message, string $answer, AiTutorProgress $progress): string
    {
        $chapter = $progress->chapter ? "Chapter: {$progress->chapter}. " : '';
        $session = $progress->current_session ? "Session: {$progress->current_session}. " : '';

        return mb_substr($chapter . $session . 'Student: ' . $message . ' Tutor: ' . $answer, 0, 900);
    }

    private function persistedHistory(int $studentId, string $subject): array
    {
        return HomeworkQuestion::query()
            ->where('student_id', $studentId)
            ->where('subject', $subject)
            ->latest('id')
            ->limit(5)
            ->get(['question', 'ai_response'])
            ->reverse()
            ->flatMap(fn (HomeworkQuestion $item) => array_filter([
                ['role' => 'user', 'content' => $item->question],
                $item->ai_response ? ['role' => 'assistant', 'content' => $item->ai_response] : null,
            ]))
            ->values()
            ->all();
    }

    private function unavailableSubjectMessage(array $subjects): string
    {
        $available = collect($subjects)
            ->map(fn (array $subject) => '• ' . ($subject['en'] ?? $subject['name'] ?? 'Subject') . (isset($subject['coeff']) ? " (Coefficient {$subject['coeff']})" : ''))
            ->implode("\n");

        return "I'm sorry, this subject is not available for your year or academic track.\n\nAvailable subjects are:\n\n{$available}";
    }
}
