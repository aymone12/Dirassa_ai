// resources/js/utils/scoreLabel.js - Shared Moroccan score labels and colors.

export function scoreToPercent(score, maxScore = 20) {
    const numericScore = Number(score) || 0;
    const numericMax = Number(maxScore) || 20;

    return Math.max(0, Math.min(100, Math.round((numericScore / numericMax) * 100)));
}

export function getScoreStatus(score, maxScore = 20) {
    const percent = scoreToPercent(score, maxScore);

    if (percent >= 70) {
        return {
            label: 'Réussi',
            tone: 'success',
            color: '#10B981',
            bg: '#D1FAE5',
            text: '#047857',
            border: '#A7F3D0',
        };
    }

    if (percent >= 35) {
        return {
            label: 'Passable',
            tone: 'warning',
            color: '#F59E0B',
            bg: '#FEF3C7',
            text: '#B45309',
            border: '#FDE68A',
        };
    }

    return {
        label: 'Échoué',
        tone: 'danger',
        color: '#EF4444',
        bg: '#FEE2E2',
        text: '#B91C1C',
        border: '#FECACA',
    };
}

export function formatScore(score, maxScore = 20) {
    const value = Number(score) || 0;
    const formatted = Number.isInteger(value) ? value : value.toFixed(1);

    return `${formatted} / ${maxScore}`;
}
