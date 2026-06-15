<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Exercise;
use App\Models\PlannerEvent;
use App\Models\Student;
use App\Models\StudentLearningSession;
use App\Models\StudySession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class StudyScheduleGenerator
{
    private const TIMEZONE = 'Africa/Casablanca';

    /**
     * Ensure a student has a canonical ordered learning queue.
     */
    public function ensureLearningQueue(Student $student): Collection
    {
        $subjects = collect($student->selected_subjects ?: $this->fallbackSubjects($student));
        $allowedSubjects = $subjects
            ->pluck('en')
            ->filter(fn ($subject) => is_string($subject) && config("learning_sessions.subjects.{$subject}"))
            ->values()
            ->all();
        $created = collect();

        if ($allowedSubjects !== []) {
            StudentLearningSession::query()
                ->where('student_id', $student->id)
                ->whereNotIn('subject', $allowedSubjects)
                ->delete();
        }

        foreach ($subjects as $subject) {
            $subjectEn = $subject['en'] ?? $subject['name'] ?? null;
            $catalog = $subjectEn ? config("learning_sessions.subjects.{$subjectEn}") : null;

            if (! $subjectEn || ! $catalog) {
                continue;
            }

            foreach (($catalog['chapters'] ?? []) as $chapter => $sessions) {
                foreach ($sessions as $session) {
                    $videoId = $session['video_id'] ?? null;
                    $learningSession = StudentLearningSession::firstOrNew([
                            'student_id' => $student->id,
                            'lesson_id' => $session['lesson_id'],
                    ]);
                    $learningSession->forceFill([
                        'subject' => $subjectEn,
                        'subject_key' => $catalog['key'],
                        'chapter' => $chapter,
                        'session_number' => $session['session'],
                        'title' => $session['title'],
                        'type' => $session['type'] ?? 'lesson',
                        'status' => $learningSession->exists ? $learningSession->status : ($session['session'] === 1 ? 'available' : 'locked'),
                        'video_id' => $videoId,
                        'video_title' => $session['title'],
                        'video_embed_url' => $videoId ? "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1&enablejsapi=1" : null,
                        'metadata' => [
                            'subject_name' => $subject['name'] ?? $subjectEn,
                            'subject_icon' => $subject['icon'] ?? null,
                            'coefficient' => $subject['coeff'] ?? null,
                        ],
                    ])->save();
                    $created->push($learningSession);
                }
            }
        }

        $this->unlockNextSessions($student);

        return $created;
    }

    /**
     * Generate one realistic week from school/study availability.
     */
    public function generateWeek(Student $student, ?Carbon $weekStart = null): Collection
    {
        $this->ensureLearningQueue($student);

        $weekStart = ($weekStart ?: Carbon::now(self::TIMEZONE))->copy()->timezone(self::TIMEZONE)->startOfWeek();
        $plannerEvents = $this->generateLessonLinkedPlannerEvents($student, $weekStart);

        if ($plannerEvents->isNotEmpty()) {
            $student->forceFill([
                'schedule_data' => [
                    ...($student->schedule_data ?? []),
                    'city' => $student->city,
                    'bac_year' => (int) $student->bac_year,
                    'track' => (string) ($student->track ?: 'sciences_physiques'),
                    'school_start_time' => $student->school_start_time ?: '08:00',
                    'school_end_time' => $student->school_end_time ?: '17:00',
                    'arrival_home_time' => $student->arrival_home_time ?: $this->studyStartFor($student),
                    'school_days' => $student->school_days ?: [1, 2, 3, 4, 5, 6],
                    'target_grade' => $student->target_grade,
                    'daily_study_hours' => max(1, (int) ($student->daily_study_hours ?: 2)),
                    'preferred_study_start' => $this->studyStartFor($student),
                    'break_duration_minutes' => (int) ($student->break_duration_minutes ?: 30),
                    'timezone' => self::TIMEZONE,
                    'generated_by' => 'lesson_linked_planner_events',
                    'sessions' => $plannerEvents->map(fn (PlannerEvent $event) => $this->plannerEventPayload($event))->values()->all(),
                    'daily_blocks' => $this->dailyBlocksFromPlannerEvents($student, $plannerEvents),
                ],
            ])->save();

            return $plannerEvents;
        }

        PlannerEvent::query()
            ->where('student_id', $student->id)
            ->whereBetween('start_time', [$weekStart->copy()->startOfDay(), $weekStart->copy()->addDays(6)->endOfDay()])
            ->delete();

        StudySession::query()
            ->where('student_id', $student->id)
            ->whereBetween('scheduled_start_at', [$weekStart->copy()->startOfDay(), $weekStart->copy()->addDays(6)->endOfDay()])
            ->delete();

        $student->forceFill([
            'schedule_data' => [
                ...($student->schedule_data ?? []),
                'city' => $student->city,
                'bac_year' => (int) $student->bac_year,
                'track' => (string) ($student->track ?: 'sciences_physiques'),
                'school_start_time' => $student->school_start_time ?: '08:00',
                'school_end_time' => $student->school_end_time ?: '17:00',
                'arrival_home_time' => $student->arrival_home_time ?: $this->studyStartFor($student),
                'school_days' => $student->school_days ?: [1, 2, 3, 4, 5, 6],
                'target_grade' => $student->target_grade,
                'daily_study_hours' => max(1, (int) ($student->daily_study_hours ?: 2)),
                'preferred_study_start' => $this->studyStartFor($student),
                'break_duration_minutes' => (int) ($student->break_duration_minutes ?: 30),
                'timezone' => self::TIMEZONE,
                'generated_by' => 'no_lesson_course_links_available',
                'sessions' => [],
                'daily_blocks' => [],
            ],
        ])->save();

        return collect();
    }

    private function generateLessonLinkedPlannerEvents(Student $student, Carbon $weekStart): Collection
    {
        $from = $weekStart->copy()->startOfDay();
        $to = $weekStart->copy()->addDays(6)->endOfDay();

        $this->deleteExistingPlannerWindow($student, $from, $to);

        $lessons = $this->lessonQueueForWeek($student);
        if ($lessons->isEmpty()) {
            return collect();
        }

        /** @var Collection<int, PlannerEvent> $events */
        $events = collect();
        $lessons = $this->prioritizedPlannerLessons($lessons, $student);
        $weeklyReviewPool = $lessons->values();
        $reviewIndex = 0;

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $date = $weekStart->copy()->addDays($dayOffset);
            [$lessonsForDay, $lessons] = $this->selectLessonsForPlannerDay($lessons, $student, $date, $dayOffset);
            $events = $this->appendLessonEventsForDay($events, $lessonsForDay, $student, $date);

            [$events, $reviewIndex] = $this->appendReviewEventForEmptyDay(
                $events,
                $lessonsForDay,
                $weeklyReviewPool,
                $reviewIndex,
                $student,
                $date,
            );
        }

        return $events;
    }

    private function deleteExistingPlannerWindow(Student $student, Carbon $from, Carbon $to): void
    {
        PlannerEvent::query()
            ->where('student_id', $student->id)
            ->whereBetween('start_time', [$from, $to])
            ->delete();

        StudySession::query()
            ->where('student_id', $student->id)
            ->whereBetween('scheduled_start_at', [$from, $to])
            ->delete();
    }

    /**
     * @return Collection<int, StudentLearningSession>
     */
    private function lessonQueueForWeek(Student $student): Collection
    {
        /** @var Collection<int, StudentLearningSession> $lessons */
        $lessons = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['available', 'in_progress', 'review'])
            ->orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderBy('subject')
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->get()
            ->filter(fn (StudentLearningSession $lesson) => $this->courseForLesson($lesson) !== null)
            ->values();

        $subjectFirstLessons = $lessons->groupBy('subject')->map->first()->values();
        $firstLessonIds = $subjectFirstLessons->pluck('id')->all();

        return $subjectFirstLessons
            ->merge($lessons->reject(fn (StudentLearningSession $lesson) => in_array($lesson->id, $firstLessonIds, true)))
            ->values();
    }

    /**
     * @param  Collection<int, StudentLearningSession>  $lessons
     * @return array{0: Collection<int, StudentLearningSession>, 1: Collection<int, StudentLearningSession>}
     */
    private function selectLessonsForPlannerDay(Collection $lessons, Student $student, Carbon $date, int $dayOffset): array
    {
        $isDayOff = $this->isDayOff($student, $date);
        $remainingDays = 7 - $dayOffset;
        $subjectsPerDay = $lessons->count() <= $remainingDays
            ? 1
            : $this->maxSubjectsForDate($student, $isDayOff);
        $subjectsScheduledToday = [];
        /** @var Collection<int, StudentLearningSession> $lessonsForDay */
        $lessonsForDay = collect();

        while ($lessons->isNotEmpty() && count($subjectsScheduledToday) < $subjectsPerDay) {
            $lessonIndex = $this->nextLessonIndexForDay($lessons, $subjectsScheduledToday);
            /** @var StudentLearningSession|null $lesson */
            $lesson = $lessonIndex === null ? null : $lessons->get($lessonIndex);

            if (! $lesson) {
                break;
            }

            $subjectsScheduledToday[] = $lesson->subject;
            $lessonsForDay = $lessonsForDay->merge([$lesson]);
            $lessons->forget($lessonIndex);
            $lessons = $lessons->values();
        }

        return [$lessonsForDay, $lessons];
    }

    /**
     * @param  Collection<int, PlannerEvent>  $events
     * @param  Collection<int, StudentLearningSession>  $lessonsForDay
     * @return Collection<int, PlannerEvent>
     */
    private function appendLessonEventsForDay(Collection $events, Collection $lessonsForDay, Student $student, Carbon $date): Collection
    {
        $isDayOff = $this->isDayOff($student, $date);
        $cursor = $this->plannerStartForDate($student, $date, $isDayOff);
        $dayEnd = $this->plannerEndForDate($student, $cursor, $isDayOff);

        foreach ($lessonsForDay as $lesson) {
            $course = $this->courseForLesson($lesson);

            if (! $course?->subject) {
                continue;
            }

            $exercise = $course->exercises()->orderBy('sort_order')->first();
            $sequenceDuration = $this->lessonSequenceDurationMinutes($exercise !== null);
            $cursor = $this->nextAvailablePlannerStart($cursor, $events, $sequenceDuration, $dayEnd);
            $sequence = $this->createLessonPlannerSequence($student, $lesson, $course, $exercise, $cursor, $isDayOff);

            $events = $events->merge($sequence);
            $cursor = $sequence->last()?->end_time?->copy()->addMinutes($this->breakMinutesBetweenSubjects())
                ?? $cursor->copy()->addMinutes($sequenceDuration + $this->breakMinutesBetweenSubjects());
        }

        return $events;
    }

    /**
     * @param  Collection<int, PlannerEvent>  $events
     * @param  Collection<int, StudentLearningSession>  $lessonsForDay
     * @param  Collection<int, StudentLearningSession>  $weeklyReviewPool
     * @return array{0: Collection<int, PlannerEvent>, 1: int}
     */
    private function appendReviewEventForEmptyDay(Collection $events, Collection $lessonsForDay, Collection $weeklyReviewPool, int $reviewIndex, Student $student, Carbon $date): array
    {
        if ($lessonsForDay->isNotEmpty() || $weeklyReviewPool->isEmpty()) {
            return [$events, $reviewIndex];
        }

        /** @var StudentLearningSession $reviewLesson */
        $reviewLesson = $weeklyReviewPool->get($reviewIndex % $weeklyReviewPool->count());
        $course = $this->courseForLesson($reviewLesson);

        if (! $course?->subject) {
            return [$events, $reviewIndex + 1];
        }

        $isDayOff = $this->isDayOff($student, $date);
        $cursor = $this->plannerStartForDate($student, $date, $isDayOff);
        $exercise = $course->exercises()->orderBy('sort_order')->first();
        $reviewEnd = $cursor->copy()->addMinutes(30);
        $events = $events->merge([
            $this->createPlannerEvent($student, $reviewLesson, $course, $exercise, 'lesson', $cursor, $reviewEnd, 20, 0, $isDayOff),
        ]);

        return [$events, $reviewIndex + 1];
    }

    private function prioritizedPlannerLessons(Collection $lessons, Student $student): Collection
    {
        return $lessons
            ->sortByDesc(fn (StudentLearningSession $lesson) => $this->priorityScoreForLesson($student, $lesson))
            ->groupBy('subject')
            ->flatMap(fn (Collection $subjectLessons) => $subjectLessons->values())
            ->values();
    }

    private function nextLessonIndexForDay(Collection $lessons, array $subjectsScheduledToday): ?int
    {
        $index = $lessons->search(fn (StudentLearningSession $lesson) => ! in_array($lesson->subject, $subjectsScheduledToday, true));

        if ($index === false) {
            return $lessons->keys()->first();
        }

        return $index;
    }

    private function lessonSequenceDurationMinutes(bool $hasExercise): int
    {
        return 30;
    }

    private function maxSubjectsForDate(Student $student, bool $isDayOff): int
    {
        $studyHours = max(1, (int) ($student->daily_study_hours ?: 2));

        return $isDayOff
            ? min(3, max(2, $studyHours))
            : min(2, max(1, $studyHours));
    }

    private function plannerEndForDate(Student $student, Carbon $start, bool $isDayOff): Carbon
    {
        $studyMinutes = max(60, (int) ($student->daily_study_hours ?: 2) * 60);
        $extraMinutes = $isDayOff ? 90 : 20;
        $end = $start->copy()->addMinutes($studyMinutes + $extraMinutes);
        $latest = Carbon::parse($start->toDateString() . ($isDayOff ? ' 22:30' : ' 23:00'), self::TIMEZONE);

        return $end->lessThan($latest) ? $end : $latest;
    }

    private function nextAvailablePlannerStart(Carbon $candidate, Collection $events, int $durationMinutes, Carbon $dayEnd): Carbon
    {
        $start = $candidate->copy();
        $end = $start->copy()->addMinutes($durationMinutes);
        $dayEvents = $events
            ->filter(fn (PlannerEvent $event) => $event->start_time->isSameDay($candidate))
            ->sortBy('start_time')
            ->values();

        foreach ($dayEvents as $event) {
            if ($this->timeRangesOverlap($start, $end, $event->start_time, $event->end_time)) {
                $start = $event->end_time->copy()->addMinutes($this->breakMinutesBetweenSubjects());
                $end = $start->copy()->addMinutes($durationMinutes);
            }
        }

        return $end->greaterThan($dayEnd) ? $start : $start;
    }

    private function timeRangesOverlap(Carbon $start, Carbon $end, Carbon $otherStart, Carbon $otherEnd): bool
    {
        return $start->lessThan($otherEnd) && $end->greaterThan($otherStart);
    }

    private function breakMinutesBetweenSubjects(): int
    {
        return 10;
    }

    private function createLessonPlannerSequence(Student $student, StudentLearningSession $lesson, Course $course, ?Exercise $exercise, Carbon $start, bool $isDayOff): Collection
    {
        $events = collect();
        $revisionEnd = $start->copy()->addMinutes(30);

        $events->push($this->createPlannerEvent($student, $lesson, $course, $exercise, 'lesson', $start, $revisionEnd, 20, 0, $isDayOff));

        $lesson->forceFill([
            'scheduled_for' => $start->toDateString(),
            'scheduled_start' => $start->format('H:i:s'),
            'scheduled_end' => $revisionEnd->format('H:i:s'),
        ])->save();

        return $events;
    }

    private function createPlannerEvent(Student $student, StudentLearningSession $lesson, Course $course, ?Exercise $exercise, string $type, Carbon $start, Carbon $end, int $xpReward, int $progressPercent, bool $isDayOff): PlannerEvent
    {
        $title = $this->displayLessonTitle($student, $course, $lesson);

        return PlannerEvent::create([
            'student_id' => $student->id,
            'user_id' => $student->user_id,
            'subject_id' => $course->subject_id,
            'student_learning_session_id' => $lesson->id,
            'lesson_id' => $lesson->lesson_id,
            'course_id' => $course->id,
            'exercise_id' => $exercise?->id,
            'exercise_set_id' => $exercise ? 'course-' . $course->id . '-exercises' : null,
            'quiz_id' => 'planner-quiz-' . $lesson->lesson_id,
            'event_type' => $type,
            'title' => $title,
            'start_time' => $start,
            'end_time' => $end,
            'status' => $lesson->status === 'completed' ? 'completed' : 'not_started',
            'priority_score' => $this->priorityScoreForLesson($student, $lesson),
            'xp_reward' => $xpReward,
            'progress_percent' => $progressPercent,
            'objectives' => $this->objectivesForPlannerEvent($type, $lesson, $title),
            'resources' => $this->resourcesForPlannerEvent($lesson, $course, $exercise),
            'metadata' => [
                'timezone' => self::TIMEZONE,
                'is_day_off' => $isDayOff,
                'lesson_title' => $title,
                'original_lesson_title' => $lesson->title,
                'content_language' => $this->studentContentLanguage($student),
                'event_label' => $type,
                'chapter' => $lesson->chapter,
                'duration_minutes' => max(1, $start->diffInMinutes($end)),
                'video_required' => true,
                'quiz_required' => true,
                'quiz_unlocked' => false,
                'workflow' => 'video_then_quiz',
                'teacher' => $course->teacher?->name,
                'class_time' => $lesson->scheduled_start && $lesson->scheduled_end
                    ? substr((string) $lesson->scheduled_start, 0, 5) . ' - ' . substr((string) $lesson->scheduled_end, 0, 5)
                    : null,
            ],
        ]);
    }

    private function courseForLesson(StudentLearningSession $lesson): ?Course
    {
        $subjectSlug = config("learning_sessions.subjects.{$lesson->subject}.slug");

        if (! $subjectSlug) {
            return null;
        }

        $courses = Course::query()
            ->with(['subject', 'teacher'])
            ->where('is_published', true)
            ->whereHas('subject', fn ($query) => $query->where('slug', $subjectSlug))
            ->orderBy('id')
            ->get();

        if ($courses->isEmpty()) {
            return null;
        }

        $ranked = $courses
            ->map(fn (Course $course) => [
                'course' => $course,
                'score' => $this->courseLessonScore($course, $lesson),
            ])
            ->sortByDesc('score')
            ->values();

        $best = $ranked->first();

        return ($best && $best['score'] > 0) ? $best['course'] : null;
    }

    private function displayLessonTitle(Student $student, Course $course, StudentLearningSession $lesson): string
    {
        $videoTitle = data_get($course->youtube_metadata, 'title') ?: $lesson->video_title;

        if ($videoTitle) {
            return $videoTitle;
        }

        if ($this->studentContentLanguage($student) === 'ar' && $course->title_ar) {
            return $course->title_ar;
        }

        return $course->title ?: $course->title_ar ?: $lesson->title;
    }

    private function studentContentLanguage(Student $student): string
    {
        return method_exists($student, 'contentLanguage') ? $student->contentLanguage() : (($student->is_biof ?? false) ? 'fr' : 'ar');
    }

    private function courseLessonScore(Course $course, StudentLearningSession $lesson): int
    {
        $metadata = is_array($course->youtube_metadata) ? $course->youtube_metadata : [];
        $haystack = $this->normalizePlannerText(implode(' ', [
            $course->title,
            $course->title_ar,
            $course->description,
            $metadata['chapter'] ?? '',
        ]));
        $needles = collect([
            $lesson->title,
            $lesson->chapter,
            str_replace(['and', '&'], ' ', $lesson->title),
            str_replace(['and', '&'], ' ', $lesson->chapter),
        ])
            ->flatMap(fn (string $value) => preg_split('/[^\p{L}\p{N}]+/u', $this->normalizePlannerText($value)) ?: [])
            ->filter(fn (string $token) => mb_strlen($token) >= 4)
            ->reject(fn (string $token) => in_array($token, ['session', 'practice', 'assessment', 'method', 'cours', 'bac'], true))
            ->unique()
            ->values();

        if ($needles->isEmpty()) {
            return 0;
        }

        return $needles->filter(fn (string $token) => str_contains($haystack, $token))->count();
    }

    private function normalizePlannerText(?string $value): string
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

    private function plannerStartForDate(Student $student, Carbon $date, bool $isDayOff): Carbon
    {
        $time = $isDayOff
            ? ($date->dayOfWeekIso === 6 ? '15:00' : '10:00')
            : ($student->arrival_home_time ? substr((string) $student->arrival_home_time, 0, 5) : $this->studyStartFor($student));

        return Carbon::parse($date->toDateString() . ' ' . $time, self::TIMEZONE);
    }

    private function isDayOff(Student $student, Carbon $date): bool
    {
        $schoolDays = $student->school_days ?: [1, 2, 3, 4, 5, 6];

        return ! in_array((int) $date->dayOfWeekIso, array_map('intval', $schoolDays), true);
    }

    private function priorityScoreForLesson(Student $student, StudentLearningSession $lesson): float
    {
        $level = (int) data_get($student->subject_levels, "levels.{$lesson->subject_key}", data_get($student->subject_levels, $lesson->subject_key, 3));
        $weaknessBoost = max(0, 5 - $level) * 0.8;
        $coefficientBoost = min(3, ((float) data_get($lesson->metadata, 'coefficient', 2)) / 2);

        return round(min(10, 4.5 + $weaknessBoost + $coefficientBoost), 1);
    }

    private function objectivesForPlannerEvent(string $type, StudentLearningSession $lesson, ?string $displayTitle = null): array
    {
        $title = $displayTitle ?: $lesson->title;

        return match ($type) {
            'revision' => ["Review the exact lesson: {$title}", 'Watch or resume the course video', 'Read the summary before practice'],
            'exercises' => ["Practice exercises for {$title}", 'Correct mistakes before the quiz'],
            'quiz' => ["Validate understanding of {$title}", 'Complete the AI quiz to mark progress'],
            default => ["Study {$title}"],
        };
    }

    private function resourcesForPlannerEvent(StudentLearningSession $lesson, Course $course, ?Exercise $exercise): array
    {
        return [
            'watch_course' => route('courses.show', $course->id),
            'read_summary' => $course->description,
            'download_pdf' => $course->pdf_url,
            'exercise_id' => $exercise?->id,
            'exercise_url' => $exercise ? route('exercises.index') : null,
            'quiz_id' => 'planner-quiz-' . $lesson->lesson_id,
            'ai_quiz' => '/planner',
            'subject_page' => $course->subject ? route('subjects.show', ['subject' => $course->subject->slug]) : null,
        ];
    }

    private function plannerEventPayload(PlannerEvent $event): array
    {
        return [
            'id' => 'planner-event-' . $event->id,
            'planner_event_id' => $event->id,
            'date' => $event->start_time->toDateString(),
            'start' => $event->start_time->format('H:i'),
            'end' => $event->end_time->format('H:i'),
            'slot' => $event->start_time->format('H:i') . '-' . $event->end_time->format('H:i'),
            'subject' => $event->subject?->name ?? '',
            'subject_name' => $event->subject?->name ?? '',
            'subject_en' => $event->learningSession?->subject ?? '',
            'label' => $event->title,
            'lesson_ids' => [$event->lesson_id],
            'learning_session_id' => $event->student_learning_session_id,
            'course_id' => $event->course_id,
            'exercise_id' => $event->exercise_id,
            'exercise_set_id' => $event->exercise_set_id,
            'quiz_id' => $event->quiz_id,
            'chapter' => $event->learningSession?->chapter,
            'session_number' => $event->learningSession?->session_number,
            'type' => $event->event_type,
            'status' => $event->status,
            'priority_score' => (float) $event->priority_score,
            'xp_reward' => $event->xp_reward,
            'progress_percent' => $event->progress_percent,
            'objectives' => $event->objectives ?? [],
            'resources' => $event->resources ?? [],
            'teacher' => data_get($event->metadata, 'teacher'),
            'class_time' => data_get($event->metadata, 'class_time'),
            'revision_time' => $event->start_time->format('H:i') . ' - ' . $event->end_time->format('H:i'),
            'is_day_off' => (bool) data_get($event->metadata, 'is_day_off', false),
            'timezone' => self::TIMEZONE,
            'content_language' => data_get($event->metadata, 'content_language'),
        ];
    }

    private function dailyBlocksFromPlannerEvents(Student $student, Collection $events): array
    {
        return $events
            ->groupBy(fn (PlannerEvent $event) => $event->start_time->toDateString())
            ->map(function (Collection $dayEvents, string $date) use ($student) {
                $start = $dayEvents->sortBy('start_time')->first()->start_time;
                $end = $dayEvents->sortByDesc('end_time')->first()->end_time;

                return [
                    'date' => $date,
                    'type' => 'Study',
                    'label' => 'Lesson-linked study plan',
                    'start' => $start->timezone(self::TIMEZONE)->toIso8601String(),
                    'end' => $end->timezone(self::TIMEZONE)->toIso8601String(),
                    'timezone' => self::TIMEZONE,
                    'is_day_off' => $this->isDayOff($student, Carbon::parse($date, self::TIMEZONE)),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pythonPlannerPlan(Student $student, Carbon $weekStart): ?array
    {
        $script = base_path('scripts/bac_planner_agent.py');

        if (! is_file($script)) {
            return null;
        }

        $payload = json_encode([
            'bac_year' => (int) $student->bac_year,
            'track' => (string) ($student->track ?: 'sciences_physiques'),
            'selected_subjects' => $student->selected_subjects ?: $this->fallbackSubjects($student),
            'city' => $student->city,
            'school_start_time' => $student->school_start_time ? substr((string) $student->school_start_time, 0, 5) : '08:00',
            'school_end_time' => $student->school_end_time ? substr((string) $student->school_end_time, 0, 5) : '17:00',
            'arrival_home_time' => $student->arrival_home_time ? substr((string) $student->arrival_home_time, 0, 5) : $this->studyStartFor($student),
            'school_days' => $student->school_days ?: [1, 2, 3, 4, 5, 6],
            'target_grade' => $student->target_grade,
            'subject_levels' => $student->subject_levels ?? [],
            'daily_study_hours' => (int) ($student->daily_study_hours ?: 2),
            'preferred_study_start' => $this->studyStartFor($student),
            'break_duration_minutes' => (int) ($student->break_duration_minutes ?: 30),
            'week_start' => $weekStart->toDateString(),
            'learning_queue' => $this->learningQueuePayload($student),
        ], JSON_UNESCAPED_UNICODE);

        $process = new Process(['python', $script], base_path(), null, $payload, 20);
        $process->run();

        if (! $process->isSuccessful()) {
            Log::warning('BAC planner Python agent failed.', [
                'student_id' => $student->id,
                'error' => $process->getErrorOutput(),
            ]);

            return null;
        }

        $result = json_decode($process->getOutput(), true);

        if (! is_array($result) || ! ($result['ok'] ?? false) || empty($result['sessions'])) {
            Log::warning('BAC planner Python agent returned no plan.', [
                'student_id' => $student->id,
                'result' => $result,
            ]);

            return null;
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function learningQueuePayload(Student $student): array
    {
        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->orderBy('subject')
            ->orderBy('chapter')
            ->orderBy('session_number')
            ->get()
            ->map(fn (StudentLearningSession $session) => [
                'lesson_id' => $session->lesson_id,
                'subject' => $session->subject,
                'chapter' => $session->chapter,
                'session_number' => $session->session_number,
                'title' => $session->title,
                'type' => $session->type,
                'status' => $session->status,
                'metadata' => $session->metadata ?? [],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $agentPlan
     * @param  array<string, mixed>  $scheduleData
     */
    private function persistPythonPlannerPlan(Student $student, Carbon $weekStart, array $agentPlan, array $scheduleData): Collection
    {
        $sessions = collect();
        $scheduleData['sessions'] = [];
        $scheduleData['daily_blocks'] = $agentPlan['daily_blocks'] ?? [];
        $scheduleData['timezone'] = $agentPlan['timezone'] ?? self::TIMEZONE;
        $scheduleData['generated_by'] = 'python_bac_planner_agent';

        foreach (($agentPlan['sessions'] ?? []) as $session) {
            $start = Carbon::parse(($session['date'] ?? $weekStart->toDateString()) . ' ' . ($session['start'] ?? '20:00'), self::TIMEZONE);
            $end = Carbon::parse(($session['date'] ?? $weekStart->toDateString()) . ' ' . ($session['end'] ?? $start->copy()->addHour()->format('H:i')), self::TIMEZONE);
            $learningSession = $this->learningSessionByLessonId($student, $session['lesson_ids'][0] ?? null);

            $studySession = StudySession::create([
                'student_id' => $student->id,
                'scheduled_start_at' => $start,
                'slot' => $session['slot'] ?? $start->format('H:i') . '-' . $end->format('H:i'),
                'subject' => $learningSession?->subject ?? ($session['subject_en'] ?? $session['subject'] ?? 'Mixed Review'),
                'topic' => $session['label'] ?? $learningSession?->title ?? 'Study Session',
                'scheduled_end_at' => $end,
                'status' => $learningSession?->status === 'completed' ? 'completed' : 'planned',
                'completed_at' => $learningSession?->completed_at,
                'metadata' => [
                    'type' => $session['type'] ?? 'lesson',
                    'lesson_id' => $learningSession?->lesson_id ?? ($session['lesson_ids'][0] ?? null),
                    'chapter' => $learningSession?->chapter ?? ($session['chapter'] ?? null),
                    'session_number' => $learningSession?->session_number ?? ($session['session_number'] ?? null),
                    'is_day_off' => (bool) ($session['is_day_off'] ?? false),
                    'timezone' => self::TIMEZONE,
                    'generated_by' => 'python_bac_planner_agent',
                    'exam_context' => $session['exam_context'] ?? null,
                    'exam_weight' => $session['exam_weight'] ?? null,
                    'weakness_score' => $session['weakness_score'] ?? null,
                    'exam_date_proximity' => $session['exam_date_proximity'] ?? null,
                    'unfinished_lessons' => $session['unfinished_lessons'] ?? null,
                    'priority_score' => $session['priority_score'] ?? null,
                    'xp_reward' => $session['xp_reward'] ?? null,
                    'next_lesson' => $session['next_lesson'] ?? null,
                    'progress_percent' => $session['progress_percent'] ?? null,
                ],
            ]);

            if ($learningSession) {
                $learningSession->forceFill([
                    'scheduled_for' => $start->toDateString(),
                    'scheduled_start' => $start->format('H:i:s'),
                    'scheduled_end' => $end->format('H:i:s'),
                ])->save();
            }

            $payload = $this->plannerPayload($studySession, $learningSession, $start);
            $payload['type'] = $session['type'] ?? $payload['type'];
            $payload['subject'] = $session['subject'] ?? $payload['subject'];
            $payload['subject_name'] = $session['subject_name'] ?? $payload['subject_name'];
            $payload['subject_en'] = $session['subject_en'] ?? $payload['subject_en'];
            $payload['label'] = $session['label'] ?? $payload['label'];
            $payload['is_day_off'] = (bool) ($session['is_day_off'] ?? false);
            $payload['timezone'] = self::TIMEZONE;

            foreach ([
                'exam_context',
                'exam_weight',
                'weakness_score',
                'exam_date_proximity',
                'unfinished_lessons',
                'priority_score',
                'xp_reward',
                'next_lesson',
                'progress_percent',
            ] as $key) {
                if (array_key_exists($key, $session)) {
                    $payload[$key] = $session[$key];
                }
            }

            $scheduleData['sessions'][] = $payload;
            $sessions->push($studySession);
        }

        $student->forceFill(['schedule_data' => $scheduleData])->save();

        return $sessions;
    }

    private function learningSessionByLessonId(Student $student, ?string $lessonId): ?StudentLearningSession
    {
        if (! $lessonId) {
            return null;
        }

        return StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->first();
    }

    public function markCompleted(Student $student, string $lessonId): void
    {
        $session = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lessonId)
            ->first();

        if (! $session) {
            return;
        }

        $session->forceFill([
            'status' => 'completed',
            'completed_at' => Carbon::now(self::TIMEZONE),
        ])->save();

        $this->unlockNextSessions($student, $session->subject);
    }

    public function unlockNextSessions(Student $student, ?string $subject = null): void
    {
        $query = StudentLearningSession::query()->where('student_id', $student->id);

        if ($subject) {
            $query->where('subject', $subject);
        }

        $query->get()
            ->groupBy('subject')
            ->each(function (Collection $sessions) {
                $ordered = $sessions
                    ->sortBy(fn (StudentLearningSession $session) => [$session->chapter, $session->session_number])
                    ->values();

                $next = $ordered->first(fn (StudentLearningSession $session) => $session->status !== 'completed');

                if ($next && $next->status === 'locked') {
                    $next->forceFill(['status' => 'available'])->save();
                }
            });
    }

    public function nextSessionFor(Student $student, string $subject, string $preferredType = 'lesson', array $excludeLessonIds = []): ?StudentLearningSession
    {
        $base = StudentLearningSession::query()
            ->where('student_id', $student->id)
            ->where('subject', $subject)
            ->where('status', '!=', 'completed')
            ->when($excludeLessonIds !== [], fn ($query) => $query->whereNotIn('lesson_id', $excludeLessonIds))
            ->orderBy('chapter')
            ->orderBy('session_number');

        return (clone $base)->where('type', $preferredType)->first() ?: $base->first();
    }

    public function normalizeSubject(string $subject): ?array
    {
        $subjects = collect(config('learning_sessions.subjects'));

        $match = $subjects->first(fn (array $config, string $name) => in_array($subject, [
            $name,
            $config['key'],
            $config['planner'],
            $config['slug'],
        ], true));

        if (! $match) {
            return null;
        }

        $name = $subjects->search($match);

        return ['name' => $name, ...$match];
    }

    private function fallbackSubjects(Student $student): array
    {
        if ($student->bac_year === 1) {
            $regional = config('bac_subjects.tracks.regional.subjects', []);
            $trackSubjects = config('bac_subjects.tracks.' . ($student->track ?: 'sciences_physiques') . '.subjects', []);
            $seen = collect($regional)->pluck('en')->all();

            return array_values([
                ...$regional,
                ...collect($trackSubjects)
                    ->reject(fn (array $subject) => in_array($subject['en'] ?? null, $seen, true))
                    ->values()
                    ->all(),
            ]);
        }

        $track = $student->track ?: 'sciences_physiques';

        return config("bac_subjects.tracks.{$track}.subjects", []);
    }

    private function weekPatternFor(Student $student): array
    {
        if ((int) $student->bac_year === 1) {
            return config('learning_sessions.regional_week_pattern');
        }

        return config('learning_sessions.week_pattern');
    }

    private function studyStartFor(Student $student): string
    {
        if ($student->preferred_study_start) {
            return substr((string) $student->preferred_study_start, 0, 5);
        }

        return '20:00';
    }

    private function studyStartForDay(Student $student, int $isoDay, string $defaultStart): string
    {
        if ($isoDay === 6) {
            return '15:00';
        }

        if ($isoDay === 7) {
            return '10:00';
        }

        return $defaultStart;
    }

    private function resolvePatternSubject(Student $student, ?string $subject): ?string
    {
        if ($subject && $this->studentHasSubject($student, $subject)) {
            return $subject;
        }

        return collect($student->selected_subjects ?: $this->fallbackSubjects($student))
            ->pluck('en')
            ->first(fn ($item) => is_string($item) && config("learning_sessions.subjects.{$item}"));
    }

    private function studentHasSubject(Student $student, string $subject): bool
    {
        return collect($student->selected_subjects ?: $this->fallbackSubjects($student))
            ->contains(fn (array $item) => ($item['en'] ?? null) === $subject);
    }

    private function plannerPayload(StudySession $studySession, ?StudentLearningSession $learningSession, Carbon $date): array
    {
        return [
            'id' => 'study-' . $studySession->id,
            'date' => $date->toDateString(),
            'slot' => $studySession->slot,
            'start' => substr($studySession->scheduled_start_at->format('H:i'), 0, 5),
            'end' => $studySession->scheduled_end_at?->format('H:i') ?? '',
            'subject' => $learningSession?->metadata['subject_name'] ?? $learningSession?->subject ?? $studySession->subject,
            'subject_name' => $learningSession?->metadata['subject_name'] ?? $learningSession?->subject,
            'subject_en' => $learningSession?->subject,
            'subject_icon' => $learningSession?->metadata['subject_icon'] ?? null,
            'coefficient' => $learningSession?->metadata['coefficient'] ?? null,
            'label' => $studySession->topic,
            'lesson_ids' => $learningSession ? [$learningSession->lesson_id] : [],
            'learning_session_id' => $learningSession?->id,
            'chapter' => $learningSession?->chapter,
            'session_number' => $learningSession?->session_number,
            'type' => $learningSession?->type ?? data_get($studySession->metadata, 'type', 'lesson'),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function dailyBlocksFor(Student $student, Carbon $date, Carbon $studyStart, Carbon $studyEnd, string $studyType): array
    {
        $schoolStart = Carbon::parse($date->toDateString() . ' ' . ($student->school_start_time ?: '08:00'), self::TIMEZONE);
        $schoolEnd = Carbon::parse($date->toDateString() . ' ' . ($student->school_end_time ?: '17:00'), self::TIMEZONE);
        $breakEnd = $studyEnd->copy()->addMinutes((int) ($student->break_duration_minutes ?: 30));

        return [
            $this->block('Morning', $schoolStart->copy()->subHour(), $schoolStart, 'Preparation'),
            $this->block('Afternoon', $schoolStart, $schoolEnd, 'School'),
            $this->block('Prayer', $schoolEnd, $schoolEnd->copy()->addMinutes(20), 'Prayer'),
            $this->block('Lunch', $schoolEnd->copy()->addMinutes(20), $schoolEnd->copy()->addMinutes(50), 'Meal'),
            $this->block('Evening', $studyStart, $studyEnd, $this->plannerTypeLabel($studyType)),
            $this->block('Break', $studyEnd, $breakEnd, 'Break'),
            $this->block('Revision', $breakEnd, $breakEnd->copy()->addMinutes(30), 'Revision'),
            $this->block('Exercises', $breakEnd->copy()->addMinutes(30), $breakEnd->copy()->addMinutes(60), 'Exercises'),
            $this->block('Mock Exam', $date->copy()->setTime(15, 0), $date->copy()->setTime(17, 0), 'Mock Exam'),
            $this->block('Dinner', $date->copy()->setTime(21, 30), $date->copy()->setTime(22, 0), 'Dinner'),
            $this->block('Sleep', $date->copy()->setTime(22, 30), $date->copy()->addDay()->setTime(6, 30), 'Sleep'),
        ];
    }

    private function block(string $type, Carbon $start, Carbon $end, string $label): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'start' => $start->timezone(self::TIMEZONE)->toIso8601String(),
            'end' => $end->timezone(self::TIMEZONE)->toIso8601String(),
            'timezone' => self::TIMEZONE,
        ];
    }

    private function plannerTypeLabel(string $type): string
    {
        return match ($type) {
            'practice' => 'Exercises',
            'review' => 'Revision',
            'mock_exam' => 'Mock Exam',
            default => 'Lesson',
        };
    }
}
