<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\StudyScheduleGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class OnboardingController extends Controller
{
    public function saveProfile(Request $request, StudyScheduleGenerator $schedule): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'bac_year' => ['required', 'integer', 'in:1,2'],
            'track' => ['nullable', 'string', 'max:80'],
            'is_biof' => ['nullable', 'boolean'],
            'preferred_language' => ['nullable', 'in:ar,fr'],
            'city' => ['required', 'string', 'max:100'],
            'school_start_time' => ['nullable', 'date_format:H:i'],
            'school_end_time' => ['nullable', 'date_format:H:i'],
            'arrival_home_time' => ['nullable', 'date_format:H:i'],
            'school_days' => ['required', 'array', 'min:1'],
            'school_days.*' => ['integer', 'between:1,6'],
            'target_grade' => ['required', 'numeric', 'between:10,20'],
            'daily_study_hours' => ['nullable', 'integer', 'between:1,5'],
            'preferred_study_start' => ['nullable', 'date_format:H:i'],
            'break_duration_minutes' => ['nullable', 'integer', 'between:5,90'],
        ]);

        $isFirstYear = (int) $validated['bac_year'] === 1;
        $track = $isFirstYear ? 'regional' : ($validated['track'] ?: 'sciences_physiques');
        $catalog = config("bac_subjects.tracks.{$track}");

        if (! $catalog || (int) $catalog['year'] !== (int) $validated['bac_year']) {
            return response()->json(['message' => 'Filière Bac invalide pour ce niveau.'], 422);
        }

        $selectedSubjects = $catalog['subjects'];
        $isBiof = (bool) ($validated['is_biof'] ?? str_contains($track, 'biof'));
        $preferredLanguage = $validated['preferred_language'] ?? ($isBiof ? 'fr' : 'ar');

        $student = $this->studentFor($request);
        $student->update([
            'full_name' => $validated['name'],
            'bac_year' => (int) $validated['bac_year'],
            'track' => $track,
            'selected_subjects' => $selectedSubjects,
            'city' => $validated['city'],
            'profile_complete_percent' => 95,
            'is_profile_complete' => true,
            'onboarding_complete' => true,
            'school_start_time' => $validated['school_start_time'] ?? '08:00',
            'school_end_time' => $validated['school_end_time'] ?? '17:00',
            'arrival_home_time' => $validated['arrival_home_time'] ?? ($validated['preferred_study_start'] ?? '20:00'),
            'school_days' => array_values(array_unique($validated['school_days'])),
            'target_grade' => $validated['target_grade'],
            'daily_study_hours' => $validated['daily_study_hours'] ?? 2,
            'preferred_study_start' => $validated['preferred_study_start'] ?? ($validated['arrival_home_time'] ?? '20:00'),
            'break_duration_minutes' => $validated['break_duration_minutes'] ?? 30,
        ] + $this->curriculumLanguageColumns($isBiof, $preferredLanguage));

        $request->user()->update(['name' => $validated['name']]);
        $schedule->generateWeek($student);

        return response()->json([
            'message' => 'Profil Bac enregistré.',
            'redirect' => route('dashboard'),
            'student' => [
                'full_name' => $student->full_name,
                'bac_year' => $student->bac_year,
                'track' => $student->track,
                'is_biof' => $student->is_biof ?? $isBiof,
                'preferred_language' => $student->preferred_language ?? $preferredLanguage,
                'city' => $student->city,
                'selected_subjects' => $student->selected_subjects,
            ],
        ]);
    }

    private function curriculumLanguageColumns(bool $isBiof, string $preferredLanguage): array
    {
        $columns = [];

        if (Schema::hasColumn('students', 'is_biof')) {
            $columns['is_biof'] = $isBiof;
        }

        if (Schema::hasColumn('students', 'preferred_language')) {
            $columns['preferred_language'] = $preferredLanguage;
        }

        return $columns;
    }

    public function saveSchedule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bac_date' => ['required', 'date', 'after:today'],
            'manual_slots' => ['nullable'],
            'schedule_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $student = $this->studentFor($request);
        $manualSlots = is_string($request->input('manual_slots'))
            ? json_decode($request->input('manual_slots'), true) ?: []
            : $request->input('manual_slots', []);
        $filePath = $request->hasFile('schedule_file')
            ? $request->file('schedule_file')->store('student-schedules')
            : null;

        $student->update([
            'schedule_data' => [
                'bac_date' => $validated['bac_date'],
                'manual_slots' => $manualSlots,
                'file_path' => $filePath,
            ],
            'weeks_until_bac' => max(1, now()->diffInWeeks(Carbon::parse($validated['bac_date']))),
        ]);

        return response()->json(['message' => 'Planning enregistré avec succès.']);
    }

    public function saveLevels(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_levels' => ['required', 'array', 'size:7'],
            'subject_levels.*' => ['required', 'integer', 'between:1,5'],
            'weaknesses' => ['nullable', 'array'],
        ]);

        $this->studentFor($request)->update([
            'subject_levels' => [
                'levels' => $validated['subject_levels'],
                'weaknesses' => $validated['weaknesses'] ?? [],
            ],
        ]);

        return response()->json(['message' => 'Niveaux enregistrés avec succès.']);
    }

    public function analyze(Request $request): JsonResponse
    {
        $student = $this->studentFor($request);
        $levels = collect($student->subject_levels['levels'] ?? []);
        $average = $levels->isNotEmpty() ? $levels->avg() : 3;
        $readiness = (int) round(($average / 5) * 100);

        $priorities = $levels
            ->sort()
            ->take(3)
            ->map(fn (int $level, string $subject) => [
                'subject' => $this->subjectLabel($subject),
                'reason' => $level <= 2
                    ? 'Priorité élevée: consolider les bases avant les exercices Bac.'
                    : 'Priorité moyenne: gagner en régularité sur les exercices types.',
            ])
            ->values();

        if ($priorities->isEmpty()) {
            $priorities = collect([
                ['subject' => 'SVT', 'reason' => 'Renforcer les chapitres à fort coefficient.'],
                ['subject' => 'PC', 'reason' => 'Travailler les méthodes de résolution.'],
                ['subject' => 'Math', 'reason' => 'Stabiliser les automatismes de calcul.'],
            ]);
        }

        $student->update(['bac_readiness' => $readiness]);

        return response()->json([
            'readiness' => $readiness,
            'priorities' => $priorities,
            'week_preview' => $this->weekPreview($priorities->pluck('subject')->all()),
        ]);
    }

    public function complete(Request $request): JsonResponse
    {
        $this->studentFor($request)->update(['onboarding_complete' => true]);

        return response()->json(['redirect' => route('dashboard')]);
    }

    private function studentFor(Request $request): Student
    {
        return Student::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'full_name' => $request->user()->name,
                'level' => 'BAC_PC',
                'bac_year' => 2,
                'track' => 'sciences_physiques',
                'selected_subjects' => config('bac_subjects.tracks.sciences_physiques.subjects'),
                'profile_complete_percent' => 40,
            ],
        );
    }

    private function subjectLabel(string $subject): string
    {
        return [
            'svt' => 'SVT',
            'pc' => 'PC',
            'math' => 'Math',
            'francais' => 'Français',
            'arabe' => 'Arabe',
            'anglais' => 'Anglais',
            'philo' => 'Philo',
        ][$subject] ?? 'SVT';
    }

    private function weekPreview(array $subjects): array
    {
        $days = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

        return collect($days)->map(fn (string $day, int $index) => [
            'day' => $day,
            'subject' => $subjects[$index % max(1, count($subjects))] ?? 'SVT',
            'topic' => $index % 2 === 0 ? 'Cours + fiche' : 'Exercices Bac',
            'duration' => $index < 5 ? '45min' : '30min',
        ])->all();
    }
}
