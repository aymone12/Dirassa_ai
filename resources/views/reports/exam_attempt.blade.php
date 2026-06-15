<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport examen BAC</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1E1B4B; font-size: 12px; }
        .card { border: 1px solid #E5E3FF; border-radius: 12px; padding: 14px; margin-bottom: 14px; }
        .muted { color: #6B7280; }
        .title { font-size: 22px; font-weight: bold; margin-bottom: 4px; }
        .score { font-size: 28px; font-weight: bold; color: #5B6CF9; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border-bottom: 1px solid #E5E3FF; padding: 8px; text-align: left; }
        th { background: #F8F7FF; font-size: 11px; text-transform: uppercase; }
        .badge { border-radius: 999px; padding: 3px 8px; font-size: 10px; font-weight: bold; }
        .success { background: #D1FAE5; color: #047857; }
        .warning { background: #FEF3C7; color: #B45309; }
        .danger { background: #FEE2E2; color: #B91C1C; }
    </style>
</head>
<body>
    <div class="card">
        <div class="title">Rapport détaillé — {{ $attempt->mockExam->title }}</div>
        <div class="muted">
            Élève: {{ $attempt->student->full_name }} · Tentative #{{ $attempt->attempt_number }} ·
            Date: {{ optional($attempt->submitted_at)->format('d/m/Y H:i') }}
        </div>
        <div class="score">{{ number_format((float) $attempt->score_out_of_20, 2) }} / 20</div>
        <div class="muted">Temps total: {{ gmdate('H:i:s', $attempt->time_spent_seconds) }}</div>
        @if($attempt->manual_score_pending)
            <p><span class="badge warning">Revue manuelle en attente</span></p>
        @endif
    </div>

    <div class="card">
        <h2>Score par compétence</h2>
        <table>
            <thead>
                <tr>
                    <th>Compétence</th>
                    <th>Score</th>
                    <th>Moyenne nationale</th>
                    <th>Temps</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attempt->competencyScores as $score)
                    @php($benchmark = $benchmarks->get($score->competency))
                    <tr>
                        <td>{{ ucfirst($score->competency) }}</td>
                        <td>{{ number_format((float) $score->score, 2) }} / {{ number_format((float) $score->max_score, 2) }}</td>
                        <td>{{ $benchmark ? number_format((float) $benchmark->national_avg_score, 2) : 'N/A' }}</td>
                        <td>{{ gmdate('H:i:s', $score->time_spent_seconds) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Détail par question</h2>
        <table>
            <thead>
                <tr>
                    <th>Question</th>
                    <th>Compétence</th>
                    <th>Points</th>
                    <th>Temps</th>
                    <th>Correction</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attempt->answers as $answer)
                    <tr>
                        <td>{{ $answer->question->question_number }}</td>
                        <td>{{ ucfirst($answer->question->competency) }}</td>
                        <td>{{ number_format((float) $answer->points_awarded, 2) }} / {{ number_format((float) $answer->question->points, 2) }}</td>
                        <td>{{ gmdate('H:i:s', $answer->time_spent_seconds) }}</td>
                        <td>{{ $answer->needs_manual_review ? 'Revue manuelle' : 'Automatique' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Progression récente</h2>
        @forelse($history as $item)
            <p>Tentative #{{ $item->attempt_number }}: {{ number_format((float) $item->score_out_of_20, 2) }} / 20</p>
        @empty
            <p class="muted">Première tentative enregistrée.</p>
        @endforelse
    </div>
</body>
</html>
