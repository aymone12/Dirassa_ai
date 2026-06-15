<?php

namespace App\Services;

class LearningContentPolicy
{
    public function subjectKey(string $subject): string
    {
        $normalized = $this->normalize($subject);

        return match (true) {
            str_contains($normalized, 'arab') || str_contains($normalized, 'arabe') => 'arabic',
            str_contains($normalized, 'franc') || str_contains($normalized, 'french') => 'french',
            str_contains($normalized, 'anglais') || str_contains($normalized, 'english') => 'english',
            str_contains($normalized, 'math') || str_contains($normalized, 'رياض') => 'math',
            str_contains($normalized, 'islam') || str_contains($normalized, 'إسلام') => 'islamic',
            str_contains($normalized, 'histoire') || str_contains($normalized, 'history') || str_contains($normalized, 'geo') || str_contains($normalized, 'جغراف') => 'history_geography',
            str_contains($normalized, 'phys') || str_contains($normalized, 'chim') || str_contains($normalized, 'فيزياء') || str_contains($normalized, 'كيمياء') => 'physics_chemistry',
            str_contains($normalized, 'svt') || str_contains($normalized, 'life') || str_contains($normalized, 'terre') || str_contains($normalized, 'الحياة') => 'svt',
            str_contains($normalized, 'philo') || str_contains($normalized, 'فلسف') => 'philosophy',
            default => 'general',
        };
    }

    public function courseLanguage(string $subject): string
    {
        return match ($this->subjectKey($subject)) {
            'math', 'physics_chemistry', 'svt', 'french' => 'fr',
            'english' => 'en',
            default => 'ar',
        };
    }

    public function exerciseLanguage(string $subject): string
    {
        return match ($this->subjectKey($subject)) {
            'french' => 'fr',
            'english' => 'en',
            default => 'ar',
        };
    }

    public function quizLanguage(string $subject): string
    {
        return $this->exerciseLanguage($subject);
    }

    public function examPracticeLabel(int $bacYear): string
    {
        return $bacYear === 1 ? 'Regional Exam Practice' : 'National Exam Practice';
    }

    public function videoMatchesLesson(array $video, string $lessonTitle, string $subject, ?string $chapter = null, ?int $bacYear = null): bool
    {
        $haystack = $this->normalize(implode(' ', array_filter([
            $video['title'] ?? null,
            $video['description'] ?? null,
            $video['channel'] ?? null,
            $video['matched_query'] ?? null,
        ])));

        if ($haystack === '' || ! $this->containsAny($haystack, $this->positiveVideoTerms($subject))) {
            return false;
        }

        if ($this->containsAny($haystack, $this->forbiddenVideoTerms($lessonTitle, $subject, $chapter))) {
            return false;
        }

        $lessonCoverage = $this->tokenCoverage($lessonTitle . ' ' . ($chapter ?? ''), $haystack);

        if ($lessonCoverage < 0.35 && $this->matchedTokenCount($lessonTitle, $haystack) < 2 && ! $this->sharedConceptGroup($lessonTitle . ' ' . ($chapter ?? ''), $haystack)) {
            return false;
        }

        if ($bacYear === 1 && ! $this->containsAny($haystack, ['1 bac', '1bac', 'premiere bac', 'première bac', 'regional', 'régional', 'جهوي', 'الأولى باك'])) {
            return false;
        }

        if ($bacYear === 2 && ! $this->containsAny($haystack, ['2 bac', '2bac', 'deuxieme bac', 'deuxième bac', 'national', 'وطني', 'الثانية باك'])) {
            return false;
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    public function positiveVideoTerms(string $subject): array
    {
        return match ($this->subjectKey($subject)) {
            'math' => ['math', 'mathematique', 'mathematiques', 'رياضيات'],
            'physics_chemistry' => ['physique', 'chimie', 'pc', 'فيزياء', 'كيمياء'],
            'svt' => ['svt', 'biologie', 'geologie', 'sciences de la vie', 'terre', 'علوم الحياة', 'جيولوجيا'],
            'philosophy' => ['philo', 'philosophie', 'فلسفة'],
            'arabic' => ['arabe', 'arabic', 'لغة عربية', 'العربية'],
            'islamic' => ['islamique', 'islamic', 'تربية اسلامية', 'التربية الإسلامية'],
            'history_geography' => ['histoire', 'geographie', 'geo', 'history', 'géographie', 'تاريخ', 'جغرافيا'],
            'english' => ['english', 'anglais', 'انجليزية', 'الإنجليزية'],
            'french' => ['francais', 'français', 'french', 'فرنسية'],
            default => ['bac', 'cours', 'درس'],
        };
    }

    /**
     * @return array<int, string>
     */
    public function forbiddenVideoTerms(string $lessonTitle, string $subject, ?string $chapter = null): array
    {
        $lesson = $this->normalize($lessonTitle . ' ' . ($chapter ?? ''));
        $groups = [
            'derivative' => ['derivee', 'derivative', 'derivation', 'مشتق', 'الاشتقاق'],
            'integral' => ['integrale', 'integral', 'integration', 'تكامل', 'الدوال الاصلية'],
            'limit' => ['limite', 'limits', 'النهايات'],
            'geometry' => ['geometrie', 'geometry', 'هندسة'],
            'probability' => ['probabilite', 'probability', 'احتمالات'],
        ];

        $current = collect($groups)
            ->filter(fn (array $terms) => $this->containsAny($lesson, $terms))
            ->keys()
            ->all();

        if (empty($current) && $this->subjectKey($subject) !== 'math') {
            return [];
        }

        return collect($groups)
            ->reject(fn (array $terms, string $key) => in_array($key, $current, true))
            ->flatten()
            ->values()
            ->all();
    }

    private function tokenCoverage(string $needle, string $haystack): float
    {
        $tokens = $this->lessonTokens($needle);

        if (empty($tokens)) {
            return 0.0;
        }

        return $this->matchedTokenCount($needle, $haystack) / count($tokens);
    }

    private function sharedConceptGroup(string $lesson, string $haystack): bool
    {
        $lesson = $this->normalize($lesson);
        $groups = [
            ['derivee', 'derivative', 'derivation', 'مشتق', 'الاشتقاق'],
            ['integrale', 'integral', 'integration', 'تكامل', 'الدوال الاصلية'],
            ['limite', 'limits', 'النهايات'],
            ['geometrie', 'geometry', 'هندسة'],
            ['probabilite', 'probability', 'احتمالات'],
            ['fonction', 'function', 'دالة'],
        ];

        return collect($groups)->contains(fn (array $terms) => $this->containsAny($lesson, $terms) && $this->containsAny($haystack, $terms));
    }

    private function matchedTokenCount(string $needle, string $haystack): int
    {
        return collect($this->lessonTokens($needle))
            ->filter(fn (string $token) => str_contains($haystack, $token))
            ->count();
    }

    /**
     * @return array<int, string>
     */
    private function lessonTokens(string $value): array
    {
        return collect(preg_split('/[^\p{L}\p{N}]+/u', $this->normalize($value)) ?: [])
            ->filter(fn (string $token) => mb_strlen($token) >= 4)
            ->reject(fn (string $token) => in_array($token, ['cours', 'lesson', 'seance', 'séance', 'chapter', 'chapitre', 'bac', 'maroc'], true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $terms
     */
    private function containsAny(string $haystack, array $terms): bool
    {
        return collect($terms)->contains(fn (string $term) => str_contains($haystack, $this->normalize($term)));
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value);
        $value = strtr($value, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ]);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }
}
