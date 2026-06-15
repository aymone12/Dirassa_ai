// resources/js/Components/Onboarding/LevelAssessment.jsx - Subject level assessment step.

import { useMemo, useState } from 'react';
import Button from '@/Components/common/Button';
import Input from '@/Components/common/Input';
import SubjectBadge from '@/Components/common/SubjectBadge';

const subjects = ['SVT', 'PC', 'Math', 'Français', 'Arabe', 'Anglais', 'Philo'];
const levelLabels = ['Très faible', 'Faible', 'Moyen', 'Bien', 'Très bien'];
const subjectKeys = {
    SVT: 'svt',
    PC: 'pc',
    Math: 'math',
    Français: 'francais',
    Arabe: 'arabe',
    Anglais: 'anglais',
    Philo: 'philo',
};

export default function LevelAssessment({ onSubmit, loading }) {
    const [levels, setLevels] = useState({});
    const [weaknesses, setWeaknesses] = useState({});
    const allCompleted = useMemo(() => subjects.every((subject) => levels[subjectKeys[subject]]), [levels]);

    const handleSubmit = (event) => {
        event.preventDefault();
        if (!allCompleted) return;
        onSubmit({ levels, weaknesses });
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <div>
                <h2 className="text-2xl font-bold text-[#1E1B4B]">Évalue ton niveau par matière</h2>
                <p className="mt-2 text-sm text-[#6B7280]">
                    Choisis un niveau pour chaque matière afin que l’IA prépare un plan réaliste.
                </p>
            </div>

            <div className="space-y-4">
                {subjects.map((subject) => {
                    const key = subjectKeys[subject];
                    return (
                        <div key={subject} className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4">
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                                <SubjectBadge subject={subject} />
                                <div className="flex flex-wrap gap-2">
                                    {levelLabels.map((label, index) => {
                                        const value = index + 1;
                                        const selected = levels[key] === value;
                                        return (
                                            <button
                                                key={label}
                                                type="button"
                                                onClick={() => setLevels((current) => ({ ...current, [key]: value }))}
                                                className={`rounded-full border px-3 py-1.5 text-xs font-bold transition ${selected ? 'border-transparent bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white' : 'border-[#E5E3FF] bg-white text-[#6B7280] hover:bg-[#F1F0FF]'}`}
                                            >
                                                {label}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                            <Input
                                placeholder="Précise ton point faible dans cette matière"
                                value={weaknesses[key] ?? ''}
                                onChange={(event) => setWeaknesses((current) => ({ ...current, [key]: event.target.value }))}
                            />
                        </div>
                    );
                })}
            </div>

            {!allCompleted && (
                <p className="rounded-2xl border border-[#FDE68A] bg-[#FEF3C7] p-3 text-sm font-semibold text-[#B45309]">
                    Sélectionne un niveau pour les 7 matières avant de continuer.
                </p>
            )}

            <Button type="submit" loading={loading} disabled={!allCompleted} className="w-full">
                Continuer vers l’analyse IA →
            </Button>
        </form>
    );
}
