<?php

namespace App\Services;

class SvtExamService
{
    private string $directory;

    public function __construct()
    {
        $this->directory = base_path('docs/exam-PDF/EXAM-SVT');
    }

    /**
     * Returns metadata for every SVT exam PDF found, sorted newest-first.
     * Each entry: ['year' => int, 'session' => 'normale'|'rattrapage', 'filename' => string, 'full_path' => string]
     */
    public function listExams(): array
    {
        if (! is_dir($this->directory)) {
            return [];
        }

        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.pdf') ?: [];
        $exams = [];

        foreach ($files as $path) {
            $filename = basename($path);
            $exams[]  = [
                'year'      => $this->extractYear($filename),
                'session'   => $this->extractSession($filename),
                'filename'  => $filename,
                'full_path' => $path,
            ];
        }

        usort($exams, fn ($a, $b) => $b['year'] <=> $a['year'] ?: strcmp($a['session'], $b['session']));

        return $exams;
    }

    /**
     * Build an AI-ready context string from the 3 most recent exams.
     * When $session is supplied, prefer files of that session.
     * Total text is capped at $charLimit characters.
     */
    public function buildContext(?string $session = null, int $charLimit = 4000): string
    {
        $exams = $this->listExams();

        if ($session) {
            $filtered = array_values(array_filter($exams, fn ($e) => $e['session'] === $session));
            if (count($filtered) > 0) {
                $exams = $filtered;
            }
        }

        $exams     = array_slice($exams, 0, 3);
        $parts     = [];
        $remaining = $charLimit;

        foreach ($exams as $exam) {
            if ($remaining <= 0) {
                break;
            }

            $text = $this->extractText($exam['full_path'], $remaining);

            if ($text !== '') {
                $label   = "Examen SVT {$exam['year']} ({$exam['session']})";
                $parts[] = "=== {$label} ===\n{$text}";
                $remaining -= mb_strlen($text) + mb_strlen($label) + 12;
            }
        }

        return implode("\n\n", $parts);
    }

    // ─── private helpers ─────────────────────────────────────────────────────

    private function extractYear(string $filename): int
    {
        preg_match('/\b(20\d{2})\b/', $filename, $m);

        return isset($m[1]) ? (int) $m[1] : 0;
    }

    private function extractSession(string $filename): string
    {
        $lower = mb_strtolower($filename);

        // Latin filenames: "rattrapage" keyword
        // Arabic filenames: الدورة الاستدراكية is longer than الدورة العادية — detect the Arabic word
        if (str_contains($lower, 'rattrapage') || str_contains($filename, 'الاستدراكية') || str_contains($filename, 'استدراكي')) {
            return 'rattrapage';
        }

        return 'normale';
    }

    private function extractText(string $fullPath, int $limit = 2000): string
    {
        if (! file_exists($fullPath)) {
            return '';
        }

        $escaped = escapeshellarg($fullPath);
        $text    = @shell_exec("pdftotext -q {$escaped} - 2>/dev/null");

        return mb_substr($text ?? '', 0, $limit);
    }
}
