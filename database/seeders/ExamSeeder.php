<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ExamSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->exams() as $data) {
            $subject = Subject::query()->where('slug', $data['subject'])->first();

            if (! $subject) {
                continue;
            }

            Exam::updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'academic_level' => $data['academic_level'],
                    'track' => $data['track'] ?? null,
                    'exam_type' => $data['exam_type'],
                    'exam_year' => $data['exam_year'],
                    'session' => $data['session'],
                ],
                [
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'pdf_url' => $data['pdf_url'],
                    'correction_pdf_url' => $data['correction_pdf_url'],
                    'level' => 'BAC_PC',
                    'academic_level' => $data['academic_level'],
                    'track' => $data['track'] ?? null,
                    'national_average' => $data['national_average'] ?? $this->nationalAverageFor($data['subject']),
                    'file_path' => $data['file_path'],
                    'region' => $data['region'],
                    'downloads_count' => $data['downloads_count'],
                ],
            );
        }
    }

    private function exams(): array
    {
        $path = database_path('seeders/data/exams_seed.json');
        $seed = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        $overrides = collect($seed['pdf_overrides'] ?? [])->keyBy(fn (array $row) => $this->overrideKey(
            $row['slug'],
            $row['academic_level'],
            $row['track'] ?? null,
            $row['exam_type'],
            (int) $row['year'],
            $row['session'],
        ));
        $rows = [];

        foreach ($seed['catalogues'] ?? [] as $catalogue) {
            foreach ($catalogue['subjects'] ?? [] as $subject) {
                foreach ($seed['years'] ?? [] as $year) {
                    foreach ($seed['sessions'] ?? [] as $session) {
                        $key = $this->overrideKey(
                            $subject['slug'],
                            $catalogue['academic_level'],
                            $catalogue['track'] ?? null,
                            $catalogue['exam_type'],
                            (int) $year,
                            $session,
                        );
                        $override = $overrides->get($key, []);
                        $sessionLabel = $session === 'normale' ? 'Session Normale' : 'Rattrapage';
                        $prefix = $catalogue['exam_type'] === 'regionale' ? 'Régional' : 'BAC';

                        $rows[] = [
                            'subject' => $subject['slug'],
                            'title' => "{$prefix} {$subject['label']} {$year} — {$sessionLabel}",
                            'description' => $subject['description'],
                            'pdf_url' => $override['pdf_url'] ?? null,
                            'correction_pdf_url' => $override['correction_pdf_url'] ?? null,
                            'file_path' => $override['file_path'] ?? null,
                            'exam_year' => (int) $year,
                            'session' => $session,
                            'exam_type' => $catalogue['exam_type'],
                            'academic_level' => $catalogue['academic_level'],
                            'track' => $catalogue['track'] ?? null,
                            'region' => $catalogue['region'] ?? null,
                            'downloads_count' => 0,
                            'national_average' => $subject['national_average'] ?? $this->nationalAverageFor($subject['slug']),
                        ];
                    }
                }
            }
        }

        return $rows;
    }

    private function overrideKey(string $slug, string $academicLevel, ?string $track, string $examType, int $year, string $session): string
    {
        return implode('|', [$slug, $academicLevel, $track ?? '', $examType, $year, $session]);
    }

    private function nationalAverageFor(string $subject): float
    {
        return [
            'svt' => 10.2,
            'pc' => 9.8,
            'math' => 9.5,
            'francais' => 10.8,
            'arabe' => 11.2,
            'anglais' => 10.5,
            'philo' => 10.0,
        ][$subject] ?? 10.0;
    }
}
