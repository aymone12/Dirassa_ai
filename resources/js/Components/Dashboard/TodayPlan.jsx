// resources/js/Components/Dashboard/TodayPlan.jsx - Today's study schedule.

import { CalendarCheck } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';

export default function TodayPlan({ sessions = [], total = '0h', loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={5} className="h-full" />;

    return (
        <Card className="h-full">
            <div className="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold text-[#1E1B4B]">Planning du jour</h2>
                    <p className="text-sm text-[#6B7280]">{total} prévues aujourd'hui</p>
                </div>
                <div className="rounded-xl bg-[#EDE9FE] p-2 text-[#5B6CF9]">
                    <CalendarCheck size={18} />
                </div>
            </div>

            {error && <EmptyState icon={CalendarCheck} title="Planning indisponible" description={error} />}

            {!error && sessions.length === 0 && (
                <EmptyState icon={CalendarCheck} title="Aucune session" description="Ton planning du jour apparaîtra ici." />
            )}

            {!error && sessions.length > 0 && (
                <div className="space-y-3">
                    {sessions.map((session) => (
                        <div key={session.slot} className="flex items-center gap-3 rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-3">
                            <div className="text-2xl">{session.emoji}</div>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-bold text-[#1E1B4B]">{session.slot}</p>
                                <p className="text-xs text-[#6B7280]">{session.time}</p>
                            </div>
                            <SubjectBadge subject={session.subject} />
                            <span className="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-[#6B7280]">
                                {session.duration}
                            </span>
                            <input type="checkbox" checked={session.done} readOnly className="rounded border-[#E5E3FF] text-[#5B6CF9]" />
                        </div>
                    ))}
                </div>
            )}
        </Card>
    );
}
