// resources/js/Components/Onboarding/PlanPreview.jsx - Final onboarding results preview.

import { CalendarCheck, Target } from 'lucide-react';
import Button from '@/Components/common/Button';
import ProgressRing from '@/Components/common/ProgressRing';
import SubjectBadge from '@/Components/common/SubjectBadge';

export default function PlanPreview({ result, onComplete, loading }) {
    const priorities = result?.priorities ?? [];
    const weekPreview = result?.week_preview ?? [];
    const readiness = result?.readiness ?? 58;

    return (
        <div className="space-y-8">
            <div>
                <h2 className="text-2xl font-bold text-[#1E1B4B]">Ton programme est prêt</h2>
                <p className="mt-2 text-sm text-[#6B7280]">
                    Voici ton niveau estimé et les priorités à travailler dès cette semaine.
                </p>
            </div>

            <div className="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,16.25rem)_minmax(0,1fr)]">
                <div className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-6 text-center">
                    <ProgressRing percent={readiness} size={120} strokeWidth={8} />
                    <p className="mt-4 text-sm font-bold text-[#1E1B4B]">Bac Readiness</p>
                    <p className="mt-1 text-xs text-[#6B7280]">estimé après 8 semaines</p>
                </div>

                <div className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-6">
                    <div className="mb-4 flex items-center gap-2">
                        <Target size={18} className="text-[#5B6CF9]" />
                        <h3 className="font-bold text-[#1E1B4B]">Top 3 priorités</h3>
                    </div>
                    <div className="space-y-3">
                        {priorities.map((priority) => (
                            <div key={priority.subject} className="rounded-2xl bg-white p-4">
                                <SubjectBadge subject={priority.subject} />
                                <p className="mt-2 text-sm text-[#6B7280]">{priority.reason}</p>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            <div>
                <div className="mb-4 flex items-center gap-2">
                    <CalendarCheck size={18} className="text-[#5B6CF9]" />
                    <h3 className="font-bold text-[#1E1B4B]">Aperçu de la première semaine</h3>
                </div>
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-7">
                    {weekPreview.map((day) => (
                        <div key={day.day} className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4">
                            <p className="mb-3 text-sm font-bold text-[#1E1B4B]">{day.day}</p>
                            <SubjectBadge subject={day.subject} />
                            <p className="mt-3 text-sm font-semibold text-[#1E1B4B]">{day.topic}</p>
                            <p className="mt-1 text-xs text-[#6B7280]">{day.duration}</p>
                        </div>
                    ))}
                </div>
            </div>

            <Button loading={loading} onClick={onComplete} className="w-full">
                Démarrer mon programme →
            </Button>
        </div>
    );
}
