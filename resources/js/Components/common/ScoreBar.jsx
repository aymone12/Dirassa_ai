// resources/js/Components/common/ScoreBar.jsx - Shared Moroccan score progress bar.

import { motion } from 'framer-motion';
import { formatScore, getScoreStatus, scoreToPercent } from '@/utils/scoreLabel';

export default function ScoreBar({ score, maxScore = 20, label, exerciseCount, className = '' }) {
    const status = getScoreStatus(score, maxScore);
    const percent = scoreToPercent(score, maxScore);

    return (
        <div className={className}>
            <div className="mb-2 flex items-center justify-between gap-4">
                <div>
                    {label && <p className="text-sm font-semibold text-[#1E1B4B]">{label}</p>}
                    {exerciseCount !== undefined && (
                        <p className="text-xs text-[#6B7280]">({exerciseCount} exercices)</p>
                    )}
                </div>
                <span className="text-sm font-bold text-[#1E1B4B]">{formatScore(score, maxScore)}</span>
            </div>
            <div className="h-2.5 overflow-hidden rounded-full bg-[#F1F0FF]">
                <motion.div
                    className="h-full rounded-full"
                    initial={{ width: 0, backgroundColor: status.color }}
                    animate={{ width: `${percent}%`, backgroundColor: status.color }}
                    transition={{ duration: 0.7, ease: 'easeOut' }}
                />
            </div>
        </div>
    );
}
