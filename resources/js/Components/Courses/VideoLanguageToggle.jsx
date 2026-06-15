export default function VideoLanguageToggle({ value, onChange, disabled = false }) {
    return (
        <div className="inline-flex rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-1">
            {[
                { id: 'fr', label: 'Français', flag: '🇫🇷' },
                { id: 'ar', label: 'العربية', flag: '🇲🇦' },
            ].map((option) => (
                <button
                    key={option.id}
                    type="button"
                    disabled={disabled}
                    onClick={() => onChange(option.id)}
                    className={`rounded-xl px-4 py-2 text-xs font-black transition ${
                        value === option.id
                            ? 'bg-white text-[#2D8FFF] shadow-sm'
                            : 'text-[#6B7280] hover:text-[#10131A]'
                    } disabled:opacity-50`}
                >
                    <span className="mr-1.5">{option.flag}</span>
                    {option.label}
                </button>
            ))}
        </div>
    );
}
