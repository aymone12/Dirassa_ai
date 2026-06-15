// resources/js/Components/common/ProgressRing.jsx - Shared SVG circular progress component.

import { motion } from 'framer-motion';

function getRingColor(percent, color) {
    if (color) return color;
    if (percent > 70) return '#10B981';
    if (percent >= 35) return '#F59E0B';
    return '#EF4444';
}

export default function ProgressRing({ percent, size = 80, strokeWidth = 6, color, className = '' }) {
    const safePercent = Math.max(0, Math.min(100, Number(percent) || 0));
    const radius = (size - strokeWidth) / 2;
    const circumference = 2 * Math.PI * radius;
    const strokeDashoffset = circumference - (safePercent / 100) * circumference;
    const ringColor = getRingColor(safePercent, color);

    return (
        <div className={`relative inline-flex items-center justify-center ${className}`}>
            <svg width={size} height={size} className="-rotate-90">
                <circle
                    cx={size / 2}
                    cy={size / 2}
                    r={radius}
                    fill="transparent"
                    stroke="#E5E3FF"
                    strokeWidth={strokeWidth}
                />
                <motion.circle
                    cx={size / 2}
                    cy={size / 2}
                    r={radius}
                    fill="transparent"
                    stroke={ringColor}
                    strokeWidth={strokeWidth}
                    strokeLinecap="round"
                    strokeDasharray={circumference}
                    initial={{ strokeDashoffset: circumference }}
                    animate={{ strokeDashoffset }}
                    transition={{ duration: 0.8, ease: 'easeOut' }}
                />
            </svg>
            <span className="absolute text-sm font-bold text-[#1E1B4B]">{safePercent}%</span>
        </div>
    );
}
