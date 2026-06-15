<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\MockExam;
use App\Models\Student;

class ExamAccessService
{
    public function academicLevel(Student $student): string
    {
        return (int) $student->bac_year === 1 ? '1ere_bac' : '2eme_bac';
    }

    public function examType(Student $student): string
    {
        return (int) $student->bac_year === 1 ? 'regionale' : 'nationale';
    }

    public function track(Student $student): string
    {
        return (int) $student->bac_year === 1 ? 'regional' : ($student->track ?: 'sciences_physiques');
    }

    public function label(Student $student): string
    {
        return (int) $student->bac_year === 1 ? '1ère Année Bac' : '2ème Année Bac';
    }

    public function title(Student $student): string
    {
        return (int) $student->bac_year === 1
            ? "L'Examen Régional (Fin de 1ère Année Bac)"
            : "L'Examen National (2ème Année Bac)";
    }

    public function welcomeMessage(Student $student): string
    {
        return (int) $student->bac_year === 1
            ? "Bienvenue ! Vous préparez l'Examen Régional de fin de 1ère année."
            : "Bienvenue ! Vous préparez l'Examen National de 2ème année du Baccalauréat.";
    }

    /**
     * @return array<int, string>
     */
    public function allowedSubjectSlugs(Student $student): array
    {
        return collect($this->subjects($student))
            ->map(fn (array $subject) => config('learning_sessions.subjects.' . ($subject['en'] ?? '') . '.slug'))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function subjects(Student $student): array
    {
        $track = $this->track($student);

        return $student->selected_subjects ?: config("bac_subjects.tracks.{$track}.subjects", []);
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(Student $student): array
    {
        return [
            'bac_year' => (int) $student->bac_year,
            'track' => $this->track($student),
            'academic_level' => $this->academicLevel($student),
            'exam_type' => $this->examType($student),
            'level_label' => $this->label($student),
            'exam_title' => $this->title($student),
            'welcome_message' => $this->welcomeMessage($student),
            'subjects' => $this->subjects($student),
            'subject_slugs' => $this->allowedSubjectSlugs($student),
        ];
    }

    public function applyExamScope($query, Student $student)
    {
        return $query
            ->where('academic_level', $this->academicLevel($student))
            ->where('exam_type', $this->examType($student))
            ->whereHas('subject', fn ($subjectQuery) => $subjectQuery->whereIn('slug', $this->allowedSubjectSlugs($student)))
            ->where(function ($trackQuery) use ($student) {
                $trackQuery->whereNull('track')->orWhere('track', $this->track($student));
            });
    }

    public function applyMockExamScope($query, Student $student)
    {
        return $query
            ->where('academic_level', $this->academicLevel($student))
            ->where('exam_type', $this->examType($student))
            ->whereHas('subject', fn ($subjectQuery) => $subjectQuery->whereIn('slug', $this->allowedSubjectSlugs($student)))
            ->where(function ($trackQuery) use ($student) {
                $trackQuery->whereNull('track')->orWhere('track', $this->track($student));
            });
    }

    public function canAccessExam(Student $student, Exam $exam): bool
    {
        return $exam->academic_level === $this->academicLevel($student)
            && $exam->exam_type === $this->examType($student)
            && in_array($exam->subject?->slug, $this->allowedSubjectSlugs($student), true)
            && ($exam->track === null || $exam->track === $this->track($student));
    }

    public function canAccessMockExam(Student $student, MockExam $exam): bool
    {
        return $exam->academic_level === $this->academicLevel($student)
            && $exam->exam_type === $this->examType($student)
            && in_array($exam->subject?->slug, $this->allowedSubjectSlugs($student), true)
            && ($exam->track === null || $exam->track === $this->track($student));
    }
}
