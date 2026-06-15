<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Exercise;
use App\Models\Student;
use App\Models\StudentResult;
use App\Models\TopicMastery;
use Illuminate\Support\Carbon;

class AdaptiveDifficultyService
{
    private const HIGH_SCORE_THRESHOLD = 14.0;

    private const LOW_SCORE_THRESHOLD = 7.0;

    private const HIGH_STREAK_FOR_HARDER = 3;

    private const LOW_STREAK_FOR_REMEDIATION = 2;

    public function recordResult(Student $student, Exercise $exercise, StudentResult $result, float $scoreOutOf20): array
    {
        $exercise->loadMissing('course.subject');
        $course = $exercise->course;

        if (! $course) {
            return $this->emptyAdaptivePayload();
        }

        $topicKey = $this->topicKey($course);
        $topicLabel = $this->topicLabel($course);
        $quality = $this->scoreToQuality($scoreOutOf20);

        $mastery = TopicMastery::firstOrNew([
            'student_id' => $student->id,
            'topic_key' => $topicKey,
        ]);

        if (! $mastery->exists) {
            $mastery->fill([
                'course_id' => $course->id,
                'subject_id' => $course->subject_id,
                'topic_label' => $topicLabel,
                'ease_factor' => 2.5,
                'interval_days' => 1,
                'recommended_difficulty' => 'moyen',
                'mode' => 'normal',
            ]);
        }

        $this->applySm2($mastery, $quality);
        $this->applyStreaks($mastery, $scoreOutOf20);
        $mastery->mastery_score = $this->computeMasteryScore($mastery);
        $this->applyAdaptiveMode($mastery);
        $mastery->last_reviewed_at = now();
        $mastery->save();

        return $this->buildAdaptivePayload($mastery, $course, $student, $exercise);
    }

    public function recommendedDifficultyForCourse(Student $student, Course $course): string
    {
        $mastery = TopicMastery::query()
            ->where('student_id', $student->id)
            ->where('topic_key', $this->topicKey($course))
            ->first();

        return $mastery?->recommended_difficulty ?? 'moyen';
    }

    private function topicKey(Course $course): string
    {
        return "course:{$course->id}";
    }

    private function topicLabel(Course $course): string
    {
        $chapter = $course->youtube_metadata['chapter'] ?? null;

        return $chapter ? "{$course->title} — {$chapter}" : $course->title;
    }

    private function scoreToQuality(float $score): int
    {
        if ($score >= self::HIGH_SCORE_THRESHOLD) {
            return 5;
        }

        if ($score >= 10) {
            return 3;
        }

        if ($score >= self::LOW_SCORE_THRESHOLD) {
            return 2;
        }

        return 1;
    }

    private function applySm2(TopicMastery $mastery, int $quality): void
    {
        $easeFactor = (float) $mastery->ease_factor;
        $intervalDays = (int) $mastery->interval_days;
        $repetitions = (int) $mastery->repetitions;

        if ($quality < 3) {
            $repetitions = 0;
            $intervalDays = 1;
            $easeFactor = max(1.3, $easeFactor - 0.2);
        } else {
            if ($repetitions === 0) {
                $intervalDays = 1;
            } elseif ($repetitions === 1) {
                $intervalDays = 6;
            } else {
                $intervalDays = max(1, (int) round($intervalDays * $easeFactor));
            }

            $repetitions++;
            $easeFactor = min(2.5, $easeFactor + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02)));
            $easeFactor = max(1.3, $easeFactor);
        }

        $mastery->repetitions = $repetitions;
        $mastery->interval_days = $intervalDays;
        $mastery->ease_factor = round($easeFactor, 2);
        $mastery->next_review_at = Carbon::now()->addDays($intervalDays);
    }

    private function applyStreaks(TopicMastery $mastery, float $score): void
    {
        if ($score >= self::HIGH_SCORE_THRESHOLD) {
            $mastery->high_score_streak = (int) $mastery->high_score_streak + 1;
            $mastery->low_score_streak = 0;
        } elseif ($score < self::LOW_SCORE_THRESHOLD) {
            $mastery->low_score_streak = (int) $mastery->low_score_streak + 1;
            $mastery->high_score_streak = 0;
        } else {
            $mastery->high_score_streak = 0;
            $mastery->low_score_streak = 0;
        }
    }

    private function applyAdaptiveMode(TopicMastery $mastery): void
    {
        if ($mastery->high_score_streak >= self::HIGH_STREAK_FOR_HARDER) {
            $mastery->mode = 'harder';
            $mastery->recommended_difficulty = 'difficile';

            return;
        }

        if ($mastery->low_score_streak >= self::LOW_STREAK_FOR_REMEDIATION) {
            $mastery->mode = 'remediation';
            $mastery->recommended_difficulty = 'facile';

            return;
        }

        $mastery->mode = 'normal';
        $mastery->recommended_difficulty = match (true) {
            $mastery->mastery_score >= 70 => 'difficile',
            $mastery->mastery_score >= 35 => 'moyen',
            default => 'facile',
        };
    }

    private function computeMasteryScore(TopicMastery $mastery): int
    {
        $easeContribution = min(100, max(0, (($mastery->ease_factor - 1.3) / 1.2) * 100));
        $repetitionContribution = min(100, $mastery->repetitions * 20);
        $streakBonus = min(20, $mastery->high_score_streak * 7);

        return (int) round(min(100, ($easeContribution * 0.4) + ($repetitionContribution * 0.4) + $streakBonus));
    }

    private function buildAdaptivePayload(TopicMastery $mastery, Course $course, Student $student, Exercise $exercise): array
    {
        $payload = [
            'mode' => $mastery->mode,
            'mastery_score' => $mastery->mastery_score,
            'recommended_difficulty' => $mastery->recommended_difficulty,
            'next_review_at' => $mastery->next_review_at?->toIso8601String(),
            'message' => $this->adaptiveMessage($mastery),
        ];

        if ($mastery->mode === 'remediation') {
            $payload['remediation'] = $this->buildRemediationPayload($course, $student, $exercise);
            $mastery->remediation_meta = $payload['remediation'];
            $mastery->save();
        }

        return $payload;
    }

    private function adaptiveMessage(TopicMastery $mastery): string
    {
        return match ($mastery->mode) {
            'harder' => 'Excellent ! Tu maîtrises ce chapitre. Les prochains exercices seront plus difficiles.',
            'remediation' => 'Mode remédiation activé : revois les bases avec des exercices guidés et des extraits vidéo.',
            default => 'Continue à t’entraîner pour consolider ta maîtrise de ce chapitre.',
        };
    }

    private function buildRemediationPayload(Course $course, Student $student, Exercise $exercise): array
    {
        $timestamps = $course->youtube_metadata['timestamps'] ?? null;

        if (! is_array($timestamps) || $timestamps === []) {
            $timestamps = $this->fallbackVideoTimestamps($course);
        }

        return [
            'scaffolding' => [
                'Étape 1 : Relis la définition clé du chapitre.',
                'Étape 2 : Regarde l’extrait vidéo recommandé ci-dessous.',
                'Étape 3 : Refais un exercice facile avant de passer au niveau moyen.',
            ],
            'video_timestamps' => $timestamps,
            'related_courses' => $this->relatedCourses($exercise, $student),
        ];
    }

    private function fallbackVideoTimestamps(Course $course): array
    {
        $durationSeconds = $course->duration_seconds ?? (($course->duration_minutes ?? 14) * 60);
        $third = max(60, (int) floor($durationSeconds / 3));

        return [
            ['label' => 'Introduction', 'seconds' => 0],
            ['label' => 'Notion centrale', 'seconds' => $third],
            ['label' => 'Méthode Bac', 'seconds' => $third * 2],
        ];
    }

    private function relatedCourses(Exercise $exercise, Student $student): array
    {
        if (! $exercise->course) {
            return [];
        }

        return Course::query()
            ->where('subject_id', $exercise->course->subject_id)
            ->where('id', '!=', $exercise->course_id)
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('level', $student->level)->orWhere('level', 'ALL');
            })
            ->orderBy('difficulty')
            ->limit(2)
            ->get(['id', 'title', 'thumbnail_url', 'duration_minutes', 'youtube_link'])
            ->map(fn (Course $related) => [
                'id' => $related->id,
                'title' => $related->title,
                'thumbnail_url' => $related->thumbnail_url,
                'duration_minutes' => $related->duration_minutes,
                'youtube_link' => $related->youtube_link,
            ])
            ->all();
    }

    private function emptyAdaptivePayload(): array
    {
        return [
            'mode' => 'normal',
            'mastery_score' => 0,
            'recommended_difficulty' => 'moyen',
            'next_review_at' => null,
            'message' => 'Maîtrise non calculée pour cet exercice.',
        ];
    }
}
