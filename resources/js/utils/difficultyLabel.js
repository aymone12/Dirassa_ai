// resources/js/utils/difficultyLabel.js - Shared exercise/course difficulty labels.

export const DIFFICULTY_LABELS = {
    facile: {
        label: 'Facile',
        timerMinutes: 3,
        bg: '#D1FAE5',
        text: '#047857',
        border: '#A7F3D0',
    },
    moyen: {
        label: 'Moyen',
        timerMinutes: 5,
        bg: '#FEF3C7',
        text: '#B45309',
        border: '#FDE68A',
    },
    difficile: {
        label: 'Difficile',
        timerMinutes: 8,
        bg: '#FEE2E2',
        text: '#B91C1C',
        border: '#FECACA',
    },
    avance: {
        label: 'Avancé',
        timerMinutes: 8,
        bg: '#EDE9FE',
        text: '#7C3AED',
        border: '#DDD6FE',
    },
};

export function normalizeDifficulty(difficulty) {
    if (!difficulty) return 'moyen';

    const value = String(difficulty).trim().toLowerCase();
    const aliases = {
        easy: 'facile',
        facile: 'facile',
        medium: 'moyen',
        moyen: 'moyen',
        hard: 'difficile',
        difficile: 'difficile',
        advanced: 'avance',
        avancé: 'avance',
        avance: 'avance',
    };

    return aliases[value] ?? 'moyen';
}

export function getDifficultyMeta(difficulty) {
    return DIFFICULTY_LABELS[normalizeDifficulty(difficulty)];
}
