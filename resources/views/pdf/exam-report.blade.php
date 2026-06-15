@php
    $score = $attempt->score_out_of_20;
    $isReviewed = ! $attempt->manual_score_pending && $score !== null;
    $scoreColor = $score >= 14 ? '#10B981' : ($score >= 7 ? '#F59E0B' : '#EF4444');
    $totalTime = max((int) $total_time, 1);
    $formatSeconds = function (?int $seconds): string {
        $seconds = max((int) $seconds, 0);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remaining = $seconds % 60;

        return sprintf('%02dh %02dmin %02ds', $hours, $minutes, $remaining);
    };
    $studentName = $student->full_name ?? $student->name ?? 'Élève';
    $studentEmail = $student->user->email ?? $student->email ?? '';
    $subjectName = $exam->subject->name ?? $exam->subject ?? 'BAC';
    $session = $exam->layout_json['session'] ?? $exam->session ?? 'normale';
    $year = $exam->exam_year ?? $exam->year ?? now()->year;
    $historyCount = $history instanceof \Illuminate\Support\Collection ? $history->count() : count($history ?? []);
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport d'examen Dirassa AI</title>
    <style>
        @page { margin: 34pt 28pt 42pt 28pt; }
        body { font-family: DejaVu Sans, sans-serif; color: #1E1B4B; font-size: 10pt; line-height: 1.45; }
        .footer { position: fixed; bottom: -24pt; left: 0; right: 0; color: #6B7280; font-size: 8pt; border-top: 1pt solid #E5E3FF; padding-top: 7pt; }
        .page-number:after { content: counter(page) " / " counter(pages); }
        .header { width: 100%; border-bottom: 2pt solid #5B6CF9; padding-bottom: 12pt; margin-bottom: 16pt; }
        .brand { font-size: 18pt; font-weight: bold; margin: 0; }
        .subtitle { color: #6B7280; font-size: 10pt; margin: 2pt 0 0 0; }
        .logo { width: 34pt; height: 34pt; border-radius: 17pt; background: #5B6CF9; color: #FFFFFF; text-align: center; line-height: 34pt; font-size: 18pt; font-weight: bold; }
        .grid { width: 100%; margin-bottom: 14pt; }
        .box { border: 1pt solid #E5E3FF; padding: 10pt; vertical-align: top; }
        .box-violet { background: #F8F7FF; }
        .label { color: #6B7280; font-weight: bold; }
        .score-section { text-align: center; border: 1pt solid #E5E3FF; padding: 18pt; margin-bottom: 16pt; }
        .score-circle { display: inline-block; width: 92pt; height: 92pt; border-radius: 46pt; border: 6pt solid {{ $scoreColor }}; color: {{ $scoreColor }}; text-align: center; line-height: 92pt; font-size: 22pt; font-weight: bold; margin-bottom: 8pt; }
        .review-box { color: #B45309; font-size: 15pt; font-weight: bold; border: 1pt solid #F59E0B; background: #FEF3C7; padding: 12pt; }
        h2 { font-size: 14pt; margin: 14pt 0 8pt 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
        th { background: #5B6CF9; color: #FFFFFF; border: 1pt solid #5B6CF9; padding: 6pt; font-size: 9pt; text-align: left; }
        td { border: 1pt solid #E5E3FF; padding: 6pt; font-size: 9pt; vertical-align: top; }
        tr.alt td { background: #F8F7FF; }
        .bar-wrap { width: 100%; height: 8pt; border: 1pt solid #E5E3FF; background: #FFFFFF; }
        .bar { height: 8pt; background: #5B6CF9; }
        .status-success { color: #047857; font-weight: bold; }
        .status-warning { color: #B45309; font-weight: bold; }
        .status-danger { color: #B91C1C; font-weight: bold; }
        .muted { color: #6B7280; }
        .section-break { page-break-after: always; }
    </style>
</head>
<body>
    <div class="footer">
        Dirassa AI — Préparation au BAC | {{ now()->format('d/m/Y') }}
        <span style="float: right;">Page <span class="page-number"></span></span>
    </div>

    <table class="header">
        <tr>
            <td style="border: 0; padding: 0;">
                <p class="brand">Dirassa AI</p>
                <p class="subtitle">Rapport d'examen</p>
            </td>
            <td style="border: 0; padding: 0; text-align: right; width: 45pt;">
                <div class="logo">D</div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td class="box" style="width: 50%;">
                <div><span class="label">Nom:</span> {{ $studentName }}</div>
                <div><span class="label">Email:</span> {{ $studentEmail }}</div>
                <div><span class="label">Date:</span> {{ $attempt->submitted_at?->format('d/m/Y à H:i') ?? now()->format('d/m/Y à H:i') }}</div>
                <div><span class="label">Tentative:</span> #{{ $attempt->attempt_number }}</div>
            </td>
            <td class="box box-violet" style="width: 50%;">
                <div><span class="label">Examen:</span> BAC {{ $subjectName }} — {{ ucfirst($session) }}</div>
                <div><span class="label">Année:</span> {{ $year }}</div>
                <div><span class="label">Durée allouée:</span> 3h00 | <span class="label">Durée réelle:</span> {{ $attempt->duration_formatted ?? $formatSeconds($attempt->time_spent_seconds) }}</div>
            </td>
        </tr>
    </table>

    <div class="score-section">
        @if($isReviewed)
            <div class="score-circle">{{ number_format((float) $score, 1) }}/20</div>
            <div class="muted">Moyenne nationale: {{ $exam->national_average !== null ? number_format((float) $exam->national_average, 1) : 'N/A' }}/20</div>
        @else
            <div class="review-box">En attente de correction manuelle</div>
            <p class="muted">Temps total: {{ $formatSeconds($attempt->time_spent_seconds) }}</p>
        @endif
    </div>

    <h2>Analyse du temps</h2>
    <table>
        <thead>
            <tr>
                <th>Partie</th>
                <th>Temps passé</th>
                <th>% du temps total</th>
            </tr>
        </thead>
        <tbody>
            @foreach([1 => 'Partie I', 2 => 'Partie II', 3 => 'Partie III'] as $partNumber => $label)
                @php
                    $seconds = (int) ($time_by_part[$partNumber] ?? 0);
                    $percent = min(100, round(($seconds / $totalTime) * 100));
                @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td>{{ $label }}</td>
                    <td>{{ $formatSeconds($seconds) }}</td>
                    <td>
                        {{ $percent }}%
                        <div class="bar-wrap"><div class="bar" style="width: {{ $percent }}%;"></div></div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Résumé des réponses</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 9%;">#</th>
                <th style="width: 34%;">Question</th>
                <th style="width: 30%;">Réponse</th>
                <th style="width: 16%;">Statut</th>
                <th style="width: 11%;">Pts</th>
            </tr>
        </thead>
        <tbody>
            @foreach($answers as $answer)
                @php
                    $question = $answer->question ?? null;
                    $needsReview = (bool) ($answer->needs_manual_review ?? $answer->flagged_for_review ?? false);
                    $isCorrect = $answer->is_correct ?? null;
                    $status = $needsReview ? 'À corriger' : ($isCorrect ? 'Correct' : 'Incorrect');
                    $statusClass = $needsReview ? 'status-warning' : ($isCorrect ? 'status-success' : 'status-danger');
                    $response = \Illuminate\Support\Str::limit($answer->answer_text ?: 'Aucune réponse', 100);
                    $questionNumber = $question?->question_number ?? $answer->question_label ?? $loop->iteration;
                    $questionText = $question?->question ?? $answer->question_label ?? 'Question';
                    $maxPoints = $question?->points ?? $answer->max_points ?? 0;
                @endphp
                <tr class="{{ $loop->even ? 'alt' : '' }}">
                    <td>{{ $questionNumber }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($questionText, 100) }}</td>
                    <td>{{ $response }}</td>
                    <td class="{{ $statusClass }}">{{ $status }}</td>
                    <td>{{ number_format((float) $answer->points_awarded, 1) }}/{{ number_format((float) $maxPoints, 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($historyCount > 1)
        <h2>Historique des tentatives</h2>
        <table>
            <thead>
                <tr>
                    <th>Tentative</th>
                    <th>Date</th>
                    <th>Score</th>
                    <th>Durée</th>
                </tr>
            </thead>
            <tbody>
                @foreach($history as $item)
                    <tr class="{{ $loop->even ? 'alt' : '' }}">
                        <td>#{{ $item->attempt_number }}</td>
                        <td>{{ $item->submitted_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $item->score_out_of_20 !== null ? number_format((float) $item->score_out_of_20, 1).'/20' : 'En revue' }}</td>
                        <td>{{ $formatSeconds($item->time_spent_seconds) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">Progression: @foreach($history as $item)#{{ $item->attempt_number }}@if(!$loop->last) → @endif @endforeach</p>
    @endif
</body>
</html>
