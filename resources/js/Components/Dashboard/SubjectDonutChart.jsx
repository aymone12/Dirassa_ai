// resources/js/Components/Dashboard/SubjectDonutChart.jsx - Subject distribution donut chart.

import { PieChart as PieIcon } from 'lucide-react';
import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import { getSubjectColor } from '@/utils/subjectColor';

export default function SubjectDonutChart({ data = [], total = 0, loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={5} />;

    return (
        <Card>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-[#1E1B4B]">Statistiques par matière</h2>
                <p className="text-sm text-[#6B7280]">Répartition des exercices réalisés</p>
            </div>

            {error && <EmptyState icon={PieIcon} title="Statistiques indisponibles" description={error} />}

            {!error && data.length === 0 && (
                <EmptyState icon={PieIcon} title="Aucune statistique" description="Réalise des exercices pour remplir ce graphique." />
            )}

            {!error && data.length > 0 && (
                <>
                    <div className="relative h-[clamp(13rem,28vw,16rem)] min-w-0">
                        <ResponsiveContainer width="100%" height="100%">
                            <PieChart margin={{ top: 8, right: 8, bottom: 8, left: 8 }}>
                                <Pie data={data} dataKey="value" nameKey="subject" innerRadius="58%" outerRadius="82%" paddingAngle={4}>
                                    {data.map((entry) => (
                                        <Cell key={entry.subject} fill={getSubjectColor(entry.subject).dot} />
                                    ))}
                                </Pie>
                                <Tooltip formatter={(value) => [`${value} exercices`, 'Total']} />
                            </PieChart>
                        </ResponsiveContainer>
                        <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div className="text-center">
                                <p className="text-xs font-semibold text-[#6B7280]">Total</p>
                                <p className="text-fluid-lg font-bold text-[#1E1B4B]">{total} exercices</p>
                            </div>
                        </div>
                    </div>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        {data.map((entry) => (
                            <div key={entry.subject} className="flex min-w-0 items-center gap-2 text-fluid-sm font-semibold text-[#6B7280]">
                                <span className={`h-2.5 w-2.5 rounded-full ${getSubjectColor(entry.subject).dotClass}`} />
                                <span className="truncate">{entry.subject} · {entry.value}</span>
                            </div>
                        ))}
                    </div>
                </>
            )}
        </Card>
    );
}
