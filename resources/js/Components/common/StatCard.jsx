// resources/js/Components/common/StatCard.jsx - Shared dashboard metric card.

import { motion } from 'framer-motion';
import { cardVariants } from '@/animations/variants';
import ProgressRing from './ProgressRing';

export default function StatCard({
    value,
    label,
    icon: Icon,
    iconBg = 'bg-[#EDE9FE] text-[#5B6CF9]',
    trend,
    trendLabel,
    progress,
    ringPercent,
    className = '',
}) {
    if (ringPercent !== undefined) {
        return (
            <motion.div
                variants={cardVariants}
                className={`relative rounded-2xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm ${className}`}
            >
                <div className="flex items-center justify-between gap-4">
                    <div className="min-w-0">
                        <div className="flex items-center gap-2">
                            {Icon && (
                                <div className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ${iconBg}`}>
                                    <Icon size={16} />
                                </div>
                            )}
                            <p className="truncate text-2xl font-black text-[#1E1B4B]">{value}</p>
                        </div>
                        <p className="mt-1 text-sm font-semibold text-[#6B7280]">{label}</p>
                    </div>
                    <ProgressRing percent={ringPercent} size={58} strokeWidth={5} />
                </div>
            </motion.div>
        );
    }

    return (
        <motion.div
            variants={cardVariants}
            className={`relative rounded-2xl border border-[#E5E3FF] bg-white p-6 shadow-dashboard-sm ${className}`}
        >
            {Icon && (
                <div className={`absolute right-5 top-5 flex h-9 w-9 items-center justify-center rounded-lg ${iconBg}`}>
                    <Icon size={18} />
                </div>
            )}
            <div className="pr-12">
                <p className="text-2xl font-bold text-[#1E1B4B]">{value}</p>
                <p className="mt-1 text-sm text-[#6B7280]">{label}</p>
            </div>
            {trendLabel && (
                <div className={`mt-4 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${trend === 'down' ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#D1FAE5] text-[#047857]'}`}>
                    {trendLabel}
                </div>
            )}
            {progress !== undefined && (
                <div className="mt-4 h-2 overflow-hidden rounded-full bg-[#F1F0FF]">
                    <motion.div
                        className="h-full rounded-full bg-gradient-to-r from-[#5B6CF9] to-[#8B5CF6]"
                        initial={{ width: 0 }}
                        animate={{ width: `${progress}%` }}
                        transition={{ duration: 0.7, ease: 'easeOut' }}
                    />
                </div>
            )}
            {ringPercent !== undefined && (
                <div className="absolute bottom-5 right-5">
                    <ProgressRing percent={ringPercent} size={64} strokeWidth={5} />
                </div>
            )}
        </motion.div>
    );
}
