const variants = {
    difficulty: {
        easy:   'bg-[#22C55E]/10 text-[#22C55E] border-[#22C55E]/20',
        medium: 'bg-[#F5A623]/10 text-[#F5A623] border-[#F5A623]/20',
        hard:   'bg-[#EF4444]/10 text-[#EF4444] border-[#EF4444]/20',
        facile: 'bg-[#22C55E]/10 text-[#22C55E] border-[#22C55E]/20',
        moyen:  'bg-[#F5A623]/10 text-[#F5A623] border-[#F5A623]/20',
        difficile: 'bg-[#EF4444]/10 text-[#EF4444] border-[#EF4444]/20',
    },
    level: {
        BAC_PC: 'bg-[#7C6AF7]/10 text-[#7C6AF7] border-[#7C6AF7]/20',
        ALL:    'bg-[#EEF2FF] text-[#5B6CF9] border-[#C7D2FE]',
    },
};

const difficultyLabels = {
    easy: 'Facile', medium: 'Moyen', hard: 'Difficile',
    facile: 'Facile', moyen: 'Moyen', difficile: 'Difficile',
};

export function DifficultyBadge({ difficulty }) {
    const cls = variants.difficulty[difficulty] ?? 'bg-[#F8F7FF] text-[#6B7280] border-[#E5E3FF]';
    return (
        <span className={`inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold ${cls}`}>
            {difficultyLabels[difficulty] ?? difficulty}
        </span>
    );
}

export function LevelBadge({ level }) {
    const cls = variants.level[level] ?? 'bg-[#F8F7FF] text-[#6B7280] border-[#E5E3FF]';
    return (
        <span className={`inline-flex items-center rounded-full border px-2 py-0.5 text-xs font-semibold ${cls}`}>
            {level === 'ALL' ? 'Tous les Bac' : level.replace('_', ' ')}
        </span>
    );
}

export function SubjectBadge({ name, color }) {
    return (
        <span
            className="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold border"
            style={{
                backgroundColor: color + '1A',
                color,
                borderColor: color + '33',
            }}
        >
            <span
                className="h-1.5 w-1.5 rounded-full"
                style={{ backgroundColor: color }}
            />
            {name}
        </span>
    );
}

export function PointsBadge({ points }) {
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-[#F5A623]/10 border border-[#F5A623]/20 px-2 py-0.5 text-xs font-semibold text-[#F5A623]">
            ★ {points} pts
        </span>
    );
}
