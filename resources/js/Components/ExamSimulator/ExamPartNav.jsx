// resources/js/Components/ExamSimulator/ExamPartNav.jsx - Multi-part exam navigation.

export default function ExamPartNav({ parts = [], activePartId, onSelect }) {
    return (
        <div className="flex gap-2 overflow-x-auto rounded-2xl border border-[#E5E3FF] bg-white p-2">
            {parts.map((part) => (
                <button
                    key={part.id}
                    type="button"
                    onClick={() => onSelect(part.id)}
                    className={`whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold transition ${activePartId === part.id ? 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white' : 'text-[#6B7280] hover:bg-[#F1F0FF]'}`}
                >
                    Partie {part.part_number}
                </button>
            ))}
        </div>
    );
}
