// resources/js/Components/ExamSimulator/ExamProgressBar.jsx - Answered question progress.

import { motion } from 'framer-motion';

export default function ExamProgressBar({ answered = 0, total = 0 }) {
    const percent = total > 0 ? Math.round((answered / total) * 100) : 0;

    return (
        <div className="rounded-2xl border border-[#E5E3FF] bg-white p-4">
            <div className="mb-2 flex items-center justify-between text-sm font-bold">
                <span className="text-[#1E1B4B]">Progression</span>
                <span className="text-[#6B7280]">{answered} / {total} questions</span>
            </div>
            <div className="h-2 overflow-hidden rounded-full bg-[#F1F0FF]">
                <motion.div
                    className="h-full rounded-full bg-gradient-to-r from-[#5B6CF9] to-[#8B5CF6]"
                    initial={{ width: 0 }}
                    animate={{ width: `${percent}%` }}
                    transition={{ duration: 0.35 }}
                />
            </div>
        </div>
    );
}
