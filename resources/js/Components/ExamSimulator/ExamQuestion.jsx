// resources/js/Components/ExamSimulator/ExamQuestion.jsx - Type-specific mock exam question.

import SubjectBadge from '@/Components/common/SubjectBadge';

export default function ExamQuestion({ question, value = '', onChange, onFocus }) {
    const isQcm = question.type === 'qcm';

    return (
        <article className="rounded-2xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm" onFocus={() => onFocus(question.id)}>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <span className="rounded-full bg-[#F1F0FF] px-3 py-1 text-sm font-black text-[#5B6CF9]">
                        Question {question.question_number}
                    </span>
                    <SubjectBadge subject="SVT" />
                </div>
                <span className="text-sm font-bold text-[#6B7280]">{question.points} pts · {question.competency}</span>
            </div>

            <p className="mb-4 text-base font-semibold leading-7 text-[#1E1B4B]">{question.question}</p>

            {isQcm ? (
                <div className="grid gap-3 sm:grid-cols-2">
                    {(question.options ?? []).map((option, index) => {
                        const letter = String.fromCharCode(65 + index);
                        const selected = value === letter;
                        return (
                            <button
                                key={option}
                                type="button"
                                onClick={() => onChange(question.id, letter)}
                                className={`rounded-2xl border p-4 text-left text-sm font-bold transition ${selected ? 'border-transparent bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white' : 'border-[#E5E3FF] bg-[#F8F7FF] text-[#1E1B4B] hover:bg-[#F1F0FF]'}`}
                            >
                                {letter}. {option}
                            </button>
                        );
                    })}
                </div>
            ) : (
                <div>
                    <textarea
                        value={value}
                        onChange={(event) => onChange(question.id, event.target.value)}
                        rows={7}
                        maxLength={1600}
                        placeholder="Rédige ta réponse avec une justification scientifique claire..."
                        className="w-full resize-none rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4 text-sm text-[#1E1B4B] outline-none focus:border-[#5B6CF9] focus:ring-4 focus:ring-[#5B6CF9]/10"
                    />
                    <p className="mt-2 text-right text-xs font-semibold text-[#6B7280]">{value.length} / 1600 caractères</p>
                </div>
            )}
        </article>
    );
}
