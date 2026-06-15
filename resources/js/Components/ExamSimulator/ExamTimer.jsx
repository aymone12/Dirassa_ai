// resources/js/Components/ExamSimulator/ExamTimer.jsx - BAC exam countdown timer.

function formatTime(seconds) {
    const safe = Math.max(0, Number(seconds) || 0);
    const hours = Math.floor(safe / 3600);
    const minutes = Math.floor((safe % 3600) / 60);
    const remainingSeconds = safe % 60;

    return [hours, minutes, remainingSeconds].map((value) => String(value).padStart(2, '0')).join(':');
}

export default function ExamTimer({ timeLeft }) {
    const danger = timeLeft <= 300;

    return (
        <div className={`rounded-2xl px-4 py-2 text-lg font-black ${danger ? 'bg-[#FEE2E2] text-[#B91C1C]' : 'bg-[#EDE9FE] text-[#5B6CF9]'}`}>
            {formatTime(timeLeft)}
        </div>
    );
}
