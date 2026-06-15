// resources/js/Components/Onboarding/AIAnalysis.jsx - Animated AI analysis checklist step.

import { useEffect, useState } from 'react';
import { CheckCircle2, Loader2 } from 'lucide-react';

const checks = [
    'Lecture de ton emploi du temps',
    'Analyse de tes niveaux par matière',
    'Calcul de ta préparation Bac',
    'Création de ta première semaine',
];

export default function AIAnalysis({ onAnalyze, onDone }) {
    const [completed, setCompleted] = useState(0);

    useEffect(() => {
        let active = true;

        const runAnalysis = async () => {
            try {
                const result = await onAnalyze();

                checks.forEach((_, index) => {
                    window.setTimeout(() => {
                        if (!active) return;
                        setCompleted(index + 1);
                    }, (index + 1) * 650);
                });

                window.setTimeout(() => {
                    if (active) onDone(result);
                }, (checks.length + 1) * 650);
            } catch (error) {
                if (active) onDone(null, 'Impossible de terminer l’analyse IA. Réessaie dans un instant.');
            }
        };

        runAnalysis();

        return () => {
            active = false;
        };
    }, [onAnalyze, onDone]);

    return (
        <div className="space-y-8 text-center">
            <div>
                <h2 className="text-2xl font-bold text-[#1E1B4B]">L’IA prépare ton programme</h2>
                <p className="mt-2 text-sm text-[#6B7280]">
                    Nous analysons tes données pour construire un plan de révision personnalisé.
                </p>
            </div>

            <div className="mx-auto max-w-xl space-y-3 text-left">
                {checks.map((label, index) => {
                    const done = completed > index;
                    return (
                        <div key={label} className="flex items-center gap-4 rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4">
                            <div className={`flex h-10 w-10 items-center justify-center rounded-xl ${done ? 'bg-[#D1FAE5] text-[#047857]' : 'bg-white text-[#5B6CF9]'}`}>
                                {done ? <CheckCircle2 size={20} /> : <Loader2 size={20} className="animate-spin" />}
                            </div>
                            <p className="font-bold text-[#1E1B4B]">{label}</p>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
