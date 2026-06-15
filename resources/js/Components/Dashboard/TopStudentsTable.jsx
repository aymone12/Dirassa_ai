// resources/js/Components/Dashboard/TopStudentsTable.jsx - Weekly leaderboard preview.

import { Trophy } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import { formatScore } from '@/utils/scoreLabel';

export default function TopStudentsTable({ students = [], loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={6} />;

    return (
        <Card>
            <div className="mb-5">
                <h2 className="text-lg font-bold text-[#1E1B4B]">Meilleurs élèves cette semaine</h2>
                <p className="text-sm text-[#6B7280]">Classement national Dirassa AI</p>
            </div>

            {error && <EmptyState icon={Trophy} title="Classement indisponible" description={error} />}

            {!error && students.length === 0 && (
                <EmptyState icon={Trophy} title="Aucun classement" description="Les meilleurs élèves apparaîtront ici cette semaine." />
            )}

            {!error && students.length > 0 && (
                <div className="safe-scroll-x">
                    <table className="min-w-[48rem] w-full text-left text-sm">
                        <thead className="text-xs uppercase text-[#6B7280]">
                            <tr>
                                <th className="pb-3 font-bold">Rang</th>
                                <th className="pb-3 font-bold">Étudiant</th>
                                <th className="pb-3 font-bold">Ville</th>
                                <th className="pb-3 font-bold">Score /20</th>
                                <th className="pb-3 font-bold">Exercices</th>
                                <th className="pb-3 font-bold">Progression</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#E5E3FF]">
                            {students.map((student) => (
                                <tr
                                    key={student.rank}
                                    className={student.isCurrent ? 'border-l-4 border-[#5B6CF9] bg-indigo-50' : ''}
                                >
                                    <td className="py-3 pl-3 font-bold text-[#1E1B4B]">#{student.rank}</td>
                                    <td className="py-3">
                                        <div className="flex items-center gap-3">
                                            <div className="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-xs font-bold text-white">
                                                {student.initials}
                                            </div>
                                            <span className="max-w-48 truncate font-bold text-[#1E1B4B]">{student.name}</span>
                                        </div>
                                    </td>
                                    <td className="py-3 text-[#6B7280]">{student.city}</td>
                                    <td className="py-3 font-bold text-[#1E1B4B]">{formatScore(student.score, 20)}</td>
                                    <td className="py-3 text-[#6B7280]">{student.exercises}</td>
                                    <td className="py-3 font-bold text-[#10B981]">{student.progression}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Card>
    );
}
