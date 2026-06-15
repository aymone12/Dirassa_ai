<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi parent Dirassa AI</title>
    <style>
        body { font-family: Arial, sans-serif; background:#F8F7FF; color:#1E1B4B; margin:0; padding:0; }
        .container { max-width:640px; margin:32px auto; background:#fff; border-radius:18px; overflow:hidden; border:1px solid #E5E3FF; }
        .header { background:linear-gradient(135deg,#5B6CF9,#8B5CF6); color:#fff; padding:28px; }
        .content { padding:28px; }
        .grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin:20px 0; }
        .card { border:1px solid #E5E3FF; border-radius:14px; padding:16px; background:#F8F7FF; }
        .label { color:#6B7280; font-size:12px; margin:0 0 6px; }
        .value { font-size:22px; font-weight:800; margin:0; }
        .footer { padding:18px 28px; color:#6B7280; font-size:12px; border-top:1px solid #E5E3FF; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin:0;">Dirassa AI - Suivi parent</h1>
            <p style="margin:8px 0 0;">{{ $student->full_name }}</p>
        </div>
        <div class="content">
            <p>Bonjour {{ $parent->name }},</p>

            @if ($type === 'inactive')
                <p><strong>Alerte :</strong> aucune activité d'étude n'a été enregistrée depuis plus de 48h.</p>
            @else
                <p>Voici le résumé réel de la semaine, calculé depuis les activités et résultats de votre enfant.</p>
            @endif

            <div class="grid">
                <div class="card">
                    <p class="label">Temps d'étude</p>
                    <p class="value">{{ $summary['weeklyStudyTime'] ?? '0min' }}</p>
                </div>
                <div class="card">
                    <p class="label">Score moyen</p>
                    <p class="value">{{ $summary['averageScore'] ?? 0 }} / 20</p>
                </div>
                <div class="card">
                    <p class="label">Préparation Bac</p>
                    <p class="value">{{ $summary['readiness'] ?? 0 }}%</p>
                </div>
                <div class="card">
                    <p class="label">Sessions manquées</p>
                    <p class="value">{{ count($summary['missedSessions'] ?? []) }}</p>
                </div>
            </div>

            <p>Connectez-vous au tableau de bord parent pour consulter les détails par matière et ajuster les objectifs.</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Dirassa AI. Email automatique de suivi familial.</p>
        </div>
    </div>
</body>
</html>
