const DAY_LABELS = {
    lundi: 'Lundi',
    mardi: 'Mardi',
    mercredi: 'Mercredi',
    jeudi: 'Jeudi',
    vendredi: 'Vendredi',
};

export default function DaySelector({ days, activeDay, onSelect }) {
    return (
        <div className="flex flex-wrap gap-2">
            {days.map((day) => (
                <button
                    key={day}
                    type="button"
                    onClick={() => onSelect(day)}
                    className={`rounded-xl px-5 py-2 text-sm font-black transition-all duration-200 ${
                        activeDay === day
                            ? 'bg-[#F5A623] text-[#0A0A0F]'
                            : 'border border-white/10 bg-white/[0.05] text-[#F0EEE8] hover:bg-white/[0.08]'
                    }`}
                >
                    {DAY_LABELS[day]}
                </button>
            ))}
        </div>
    );
}
