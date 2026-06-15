<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateExerciseRequest;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\StudentDocument;
use App\Models\StudentResult;
use App\Services\AdaptiveDifficultyService;
use App\Services\BluesMindService;
use App\Services\ReadinessService;
use App\Services\StudentActivityService;
use App\Services\StudentPointsService;
use App\Services\SvtExamService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExerciseController extends Controller
{
    use ApiResponse;

    public function show(Exercise $exercise): JsonResponse
    {
        $exercise->load('course.subject');

        return $this->success($exercise);
    }

    public function submit(
        Request $request,
        Exercise $exercise,
        AdaptiveDifficultyService $adaptive,
        StudentActivityService $activity,
        StudentPointsService $points,
        ReadinessService $readiness,
    ): JsonResponse {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:2000'],
            'time_spent_seconds' => ['nullable', 'integer', 'min:0'],
            'violations_count' => ['nullable', 'integer', 'min:0', 'max:10'],
            'auto_submitted' => ['nullable', 'boolean'],
        ]);

        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $existing = StudentResult::where('student_id', $student->id)
            ->where('exercise_id', $exercise->id)
            ->first();

        if ($existing) {
            return $this->error("Tu as déjà répondu à cet exercice.", 409);
        }

        $isCorrect = $this->checkAnswer(
            $validated['answer'],
            $exercise->correct_answer,
            $exercise->type,
            $exercise->options,
        );
        $pointsEarned = $isCorrect ? $exercise->points : 0;
        $maxPoints = max(1, (int) $exercise->points);
        $scoreOutOf20 = round(($pointsEarned / $maxPoints) * 20, 1);

        $result = StudentResult::create([
            'student_id' => $student->id,
            'exercise_id' => $exercise->id,
            'answer_submitted' => $validated['answer'],
            'is_correct' => $isCorrect,
            'points_earned' => $pointsEarned,
            'time_spent_seconds' => $validated['time_spent_seconds'] ?? null,
            'violations_count' => $validated['violations_count'] ?? 0,
            'auto_submitted' => $validated['auto_submitted'] ?? false,
            'completed_at' => now(),
        ]);

        $exercise->load('course.subject');
        $adaptivePayload = $adaptive->recordResult($student, $exercise, $result, $scoreOutOf20);
        $activity->record($student, 'exercise_submitted', $result, $validated['time_spent_seconds'] ?? 0, [
            'exercise_id' => $exercise->id,
            'course_id' => $exercise->course_id,
            'subject' => $exercise->course?->subject?->slug,
            'score_out_of_20' => $scoreOutOf20,
        ]);
        $points->award(
            $student,
            'exercise_submitted',
            $points->pointsForExercise($scoreOutOf20, $validated['time_spent_seconds'] ?? 0),
            $result,
            ['subject' => $exercise->course?->subject?->slug, 'message' => 'Exercice terminé.'],
        );
        $readiness->recalculate($student);

        $response = [
            'is_correct' => $isCorrect,
            'points_earned' => $pointsEarned,
            'score_out_of_20' => $scoreOutOf20,
            'correct_answer' => $exercise->correct_answer,
            'explanation' => $exercise->explanation,
            'result_id' => $result->id,
            'adaptive' => $adaptivePayload,
        ];

        if (! $isCorrect && $pointsEarned === 0) {
            $response['remediation_courses'] = $this->getRemediationCourses($exercise, $student);
            $response['message'] = "Ce n'est pas grave ! Voici des cours qui peuvent t'aider à mieux comprendre ce chapitre.";
        }

        if (($adaptivePayload['mode'] ?? 'normal') === 'remediation' && isset($adaptivePayload['remediation'])) {
            $response['remediation'] = $adaptivePayload['remediation'];
        }

        return $this->success($response, $isCorrect ? 'Bonne réponse !' : 'Mauvaise réponse.');
    }

    public function generate(GenerateExerciseRequest $request, BluesMindService $ai, SvtExamService $svt): JsonResponse
    {
        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $course = Course::with('subject')->findOrFail($request->validated('course_id'));
        $type = $request->validated('type');
        $difficulty = $request->validated('difficulty');
        $contentLanguage = $this->studentContentLanguage($student);
        $lessonTitle = $request->validated('lesson_title') ?: $this->courseDisplayTitle($course, $contentLanguage);

        if ($difficulty === 'adaptive') {
            $difficulty = app(AdaptiveDifficultyService::class)->recommendedDifficultyForCourse($student, $course);
        }
        $count      = $request->validated('count');
        $source     = $request->validated('source') ?? 'course_documents';
        $session    = $request->validated('session');

        $issvt = $source === 'svt_exams'
            || str_contains(mb_strtolower($course->subject->name ?? ''), 'svt');

        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
        $lessonContextText = $this->lessonContextText($course, $lessonTitle, $metadata, [
            'chapter' => $request->validated('chapter'),
            'video_title' => $request->validated('video_title'),
        ]);
        $concepts = $this->lessonConcepts($lessonContextText, $course->subject->name ?? '', $contentLanguage);
        $forbiddenTopics = $this->forbiddenExerciseTopics($lessonContextText, $course->subject->name ?? '', $contentLanguage);
        $context = "Lesson title (must match exactly): {$lessonTitle}\n";
        $context .= "Subject: {$course->subject->name}\n";
        $context .= "Chapter/Summary: " . trim(($request->validated('chapter') ?? '') . ' ' . ($metadata['chapter'] ?? '') . ' ' . ($course->description ?? '')) . "\n";
        $context .= "Video title: " . ($request->validated('video_title') ?: ($metadata['title'] ?? $course->video_title ?? '')) . "\n";
        $context .= "Video description/transcript excerpt: " . mb_substr(trim(($metadata['description'] ?? '') . ' ' . ($metadata['transcript'] ?? '') . ' ' . ($metadata['transcript_excerpt'] ?? '')), 0, 1800) . "\n";
        $context .= "Main concepts extracted from this exact lesson: " . implode(', ', $concepts) . "\n";
        $context .= "Forbidden off-topic exercise themes: " . implode(', ', $forbiddenTopics) . "\n";
        $context .= "Student Bac year: {$student->bac_year}\n";
        $context .= "Student track: {$student->track}\n";
        $context .= "BIOF: " . (($student->is_biof ?? false) ? 'yes' : 'no') . "\n";
        $context .= "Required exercise language: " . ($contentLanguage === 'fr' ? 'French' : 'Arabic') . "\n";
        $context .= "Language contract JSON: {\"question_language\":\"{$contentLanguage}\",\"answer_language\":\"{$contentLanguage}\",\"explanation_language\":\"{$contentLanguage}\"}\n";

        if ($source === 'svt_exams' && $issvt) {
            $examContext = $svt->buildContext($session, 4000);
            if ($examContext !== '') {
                $label    = $session ? "session {$session}" : "toutes sessions";
                $context .= "\nExtraits d'examens nationaux SVT ({$label}) :\n{$examContext}\n";
            }
        } else {
            $documents = StudentDocument::where('student_id', $student->id)
                ->where('course_id', $course->id)
                ->get();

            $context .= "Nombre de documents fournis : " . $documents->count() . "\n";

            foreach ($documents as $doc) {
                $text = $this->extractPdfText($doc->stored_path, 2000);
                if ($text) {
                    $context .= "\nExtrait du document '{$doc->original_name}' :\n{$text}\n";
                }
            }
        }

        $sessionNote = ($session === 'rattrapage')
            ? "\nCet étudiant prépare la session de RATTRAPAGE : base les exercices sur des thèmes souvent ciblés en rattrapage, en insistant sur la méthode à suivre pour chaque réponse."
            : '';

        $prompt = <<<PROMPT
En te basant UNIQUEMENT sur ce contexte :

{$context}

Génère {$count} exercice(s) de type '{$type}' pour cette leçon exacte.
Difficulté : {$difficulty}.{$sessionNote}

RÈGLES OBLIGATOIRES :
- Les exercices doivent porter uniquement sur la leçon "{$lessonTitle}".
- Analyse le titre, le résumé, le titre vidéo, la description/transcription et les documents avant d’écrire les questions.
- Génère uniquement à partir des concepts listés dans "Main concepts extracted from this exact lesson".
- Priorise le contenu/transcript de la leçon sur le nom général du chapitre ou de la matière.
- N’utilise jamais les thèmes interdits sauf s’ils apparaissent explicitement dans le contexte de la leçon.
- Utilise uniquement la langue demandée dans le contexte.
- Si la langue demandée est Arabic, la question, la réponse, les options, l'explication et la méthode doivent être entièrement en arabe.
- Ne traduis pas automatiquement le titre de la leçon.
- Reprends la terminologie exacte de la leçon.
- Respecte la filière, l'année Bac et le statut BIOF de l'étudiant.
- Si le contexte est insuffisant, génère des exercices directement liés au titre exact et aux concepts extraits, pas des questions génériques de méthodologie.

RÈGLE PHILOSOPHIE BAC :
- Si la leçon porte sur "مفهوم الشخص", les exercices doivent porter sur الشخص والهوية، الشخص والوعي، الشخص والمسؤولية، ومواقف الفلاسفة المرتبطة بمفهوم الشخص.
- N’écris pas de questions sur المنهجية الفلسفية، الإشكالية الفلسفية، أو كتابة المقال الفلسفي sauf si ces thèmes sont explicitement présents dans le contexte.

Chaque exercice DOIT inclure une clé "method" : 2 à 3 phrases expliquant la démarche et les règles à suivre pour répondre correctement à ce type de question dans un examen national.

Format JSON STRICT — tableau d'objets avec ces clés exactes :
- question (string)
- correct_answer (string)
- explanation (string, 2-3 phrases)
- method (string, démarche à suivre pour répondre)
- options (array de 4 strings si quiz, null si problème)
- points (10 si facile, 20 si moyen, 30 si difficile)

Réponds UNIQUEMENT avec le JSON brut, sans texte avant ni après.
PROMPT;

        try {
            $raw  = $ai->askRaw($prompt);
            $raw  = preg_replace('/^```json\s*/m', '', $raw);
            $raw  = preg_replace('/```\s*$/m', '', $raw);
            $data = json_decode(trim($raw), true);
        } catch (\Exception $e) {
            return $this->error('Service IA indisponible. Réessaie dans quelques instants.', 503);
        }

        if (! is_array($data)) {
            return $this->error('Impossible de générer les exercices. Réessaie.', 422);
        }

        $data = collect($data)
            ->filter(fn ($ex) => $this->generatedExerciseMatchesLesson((array) $ex, $lessonContextText, $forbiddenTopics))
            ->values();

        if ($data->isEmpty()) {
            return $this->error('Les exercices générés étaient hors sujet. Réessaie avec un document ou une leçon plus précise.', 422);
        }

        $saved = $data->map(fn ($ex) => Exercise::create([
            'course_id'      => $course->id,
            'type'           => $type === 'quiz' ? 'qcm' : 'probleme',
            'question'       => $ex['question'] ?? '',
            'question_ar'    => $contentLanguage === 'ar' ? ($ex['question'] ?? '') : null,
            'correct_answer' => $ex['correct_answer'] ?? '',
            'explanation'    => ($ex['explanation'] ?? '') . (isset($ex['method']) ? "\n\nMéthode : " . $ex['method'] : ''),
            'explanation_ar' => $contentLanguage === 'ar' ? (($ex['explanation'] ?? '') . (isset($ex['method']) ? "\n\nالمنهجية: " . $ex['method'] : '')) : null,
            'options'        => $ex['options'] ?? null,
            'points'         => $ex['points'] ?? 10,
            'difficulty'     => $difficulty,
        ]));

        return $this->success($saved, 'Exercices générés avec succès !');
    }

    private function studentContentLanguage($student): string
    {
        return method_exists($student, 'contentLanguage') ? $student->contentLanguage() : (($student->is_biof ?? false) ? 'fr' : 'ar');
    }

    private function courseDisplayTitle(Course $course, string $language): string
    {
        return $language === 'ar' && $course->title_ar
            ? $course->title_ar
            : ($course->title ?: $course->title_ar);
    }

    private function lessonContextText(Course $course, string $lessonTitle, array $metadata, array $overrides = []): string
    {
        return $this->normalizeExerciseText(implode(' ', array_filter([
            $lessonTitle,
            $overrides['chapter'] ?? null,
            $overrides['video_title'] ?? null,
            $course->title,
            $course->title_ar,
            $course->description,
            $metadata['chapter'] ?? null,
            $metadata['title'] ?? null,
            $metadata['description'] ?? null,
            $metadata['transcript'] ?? null,
            $metadata['transcript_excerpt'] ?? null,
        ])));
    }

    private function lessonConcepts(string $context, string $subject, string $language): array
    {
        if ($this->isPersonConceptLesson($context)) {
            return ['الشخص والهوية', 'الشخص والوعي', 'الشخص والمسؤولية', 'مواقف الفلاسفة حول مفهوم الشخص'];
        }

        $map = [
            'integral' => $language === 'ar' ? ['الدالة الأصلية', 'التكامل المحدد', 'حساب المساحة'] : ['fonction primitive', 'intégrale définie', 'calcul d’aire'],
            'derive' => $language === 'ar' ? ['العدد المشتق', 'الدالة المشتقة', 'المماس'] : ['nombre dérivé', 'fonction dérivée', 'tangente'],
            'limite' => $language === 'ar' ? ['النهاية', 'الاتصال', 'السلوك قرب نقطة'] : ['limite', 'continuité', 'comportement au voisinage'],
        ];

        foreach ($map as $needle => $concepts) {
            if (str_contains($context, $needle)) {
                return $concepts;
            }
        }

        return $language === 'ar'
            ? ['عنوان الدرس الدقيق', 'مصطلحات الدرس', 'الأفكار الواردة في الفيديو']
            : ['titre exact de la leçon', 'terminologie du cours', 'idées vues dans la vidéo'];
    }

    private function forbiddenExerciseTopics(string $context, string $subject, string $language): array
    {
        $normalizedSubject = $this->normalizeExerciseText($subject);

        if ($this->isPersonConceptLesson($context) || str_contains($normalizedSubject, 'philosophie') || str_contains($normalizedSubject, 'فلسفة')) {
            return $language === 'ar'
                ? ['المنهجية الفلسفية', 'الإشكالية الفلسفية', 'كتابة المقال الفلسفي']
                : ['méthodologie philosophique', 'problématique en philosophie', 'rédaction de la dissertation'];
        }

        return ['generic methodology', 'unrelated chapter', 'random subject'];
    }

    private function generatedExerciseMatchesLesson(array $exercise, string $context, array $forbiddenTopics): bool
    {
        $text = $this->normalizeExerciseText(implode(' ', array_filter([
            $exercise['question'] ?? null,
            $exercise['correct_answer'] ?? null,
            $exercise['explanation'] ?? null,
            $exercise['method'] ?? null,
            implode(' ', (array) ($exercise['options'] ?? [])),
        ])));

        if ($text === '') {
            return false;
        }

        foreach ($forbiddenTopics as $topic) {
            $normalizedTopic = $this->normalizeExerciseText($topic);

            if ($normalizedTopic !== '' && str_contains($text, $normalizedTopic) && ! str_contains($context, $normalizedTopic)) {
                return false;
            }
        }

        return true;
    }

    private function isPersonConceptLesson(string $context): bool
    {
        return str_contains($context, 'مفهوم الشخص')
            || (str_contains($context, 'الشخص') && (str_contains($context, 'الهوية') || str_contains($context, 'الوعي') || str_contains($context, 'المسؤولية')));
    }

    private function normalizeExerciseText(?string $value): string
    {
        $value = mb_strtolower((string) $value);
        $value = strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private function checkAnswer(string $given, string $correct, string $type, ?array $options = null): bool
    {
        $given = mb_strtolower(trim($given));
        $correct = mb_strtolower(trim($correct));

        if (in_array($type, ['qcm', 'quiz'], true) && is_array($options) && $options !== []) {
            $letters = ['a', 'b', 'c', 'd'];

            if (strlen($correct) === 1 && in_array($correct, $letters, true)) {
                $index = array_search($correct, $letters, true);
                $correct = mb_strtolower(trim((string) ($options[$index] ?? $correct)));
            }

            if (strlen($given) === 1 && in_array($given, $letters, true)) {
                $index = array_search($given, $letters, true);
                $given = mb_strtolower(trim((string) ($options[$index] ?? $given)));
            }
        }

        return $given === $correct;
    }

    private function getRemediationCourses(Exercise $exercise, $student): array
    {
        if (! $exercise->course) {
            return [];
        }

        return Course::where('subject_id', $exercise->course->subject_id)
            ->where('id', '!=', $exercise->course_id)
            ->where('is_published', true)
            ->where(function ($q) use ($student) {
                $q->where('level', $student->level)->orWhere('level', 'ALL');
            })
            ->withCount(['exercises as completed_count' => function ($q) use ($student) {
                $q->whereHas('results', fn ($r) => $r->where('student_id', $student->id));
            }])
            ->orderBy('completed_count', 'asc')
            ->limit(2)
            ->get(['id', 'title', 'thumbnail_url', 'duration_minutes', 'subject_id'])
            ->toArray();
    }

    private function extractPdfText(string $storedPath, int $limit = 2000): string
    {
        $fullPath = storage_path('app/private/' . $storedPath);

        if (! file_exists($fullPath)) {
            return '';
        }

        $text = @shell_exec("pdftotext -q " . escapeshellarg($fullPath) . " - 2>/dev/null");

        return mb_substr($text ?? '', 0, $limit);
    }
}
