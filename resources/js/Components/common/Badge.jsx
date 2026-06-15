// resources/js/Components/common/Badge.jsx - Shared status, difficulty, and neutral badges.

import { getDifficultyMeta } from '@/utils/difficultyLabel';
import { getScoreStatus } from '@/utils/scoreLabel';

const toneClasses = {
    neutral: 'border-[#E5E3FF] bg-[#F8F7FF] text-[#6B7280]',
    success: 'border-[#A7F3D0] bg-[#D1FAE5] text-[#047857]',
    warning: 'border-[#FDE68A] bg-[#FEF3C7] text-[#B45309]',
    danger: 'border-[#FECACA] bg-[#FEE2E2] text-[#B91C1C]',
    primary: 'border-[#DDD6FE] bg-[#EDE9FE] text-[#5B6CF9]',
};

export default function Badge({ children, tone = 'neutral', className = '' }) {
    return (
        <span className={`inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-bold ${toneClasses[tone]} ${className}`}>
            {children}
        </span>
    );
}

export function DifficultyBadge({ difficulty }) {
    const meta = getDifficultyMeta(difficulty);
    const tone = meta.label === 'Facile' ? 'success' : meta.label === 'Moyen' ? 'warning' : 'danger';

    return <Badge tone={tone}>{meta.label}</Badge>;
}

export function ScoreBadge({ score, maxScore = 20 }) {
    const status = getScoreStatus(score, maxScore);

    return <Badge tone={status.tone}>{status.label}</Badge>;
}
