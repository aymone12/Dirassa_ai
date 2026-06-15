// resources/js/Components/Dashboard/RecentResults.jsx - Recent exercise results table.

import { ClipboardList } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import { ScoreBadge } from '@/Components/common/Badge';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';
import { formatScore } from '@/utils/scoreLabel';

export default function RecentResults({ results = [], loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={5} />;

    return (
        <Card>
            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="min-w-0">
                    <h2 className="text-lg font-bold text-[#1E1B4B]">Derniers résultats d'exercices</h2>
                    <p className="text-sm text-[#6B7280]">Scores récents sur 20</p>
                </div>
                <a href="/exercises" className="text-sm font-bold text-[#5B6CF9]">Voir mes résultats →</a>
            </div>

            {error && <EmptyState icon={ClipboardList} title="Résultats indisponibles" description={error} />}

            {!error && results.length === 0 && (
                <EmptyState icon={ClipboardList} title="Aucun résultat" description="Termine un exercice pour afficher tes scores." />
            )}

            {!error && results.length > 0 && (
                <div className="safe-scroll-x">
                    <table className="min-w-[42rem] w-full text-left text-sm">
                        <thead className="text-xs uppercase text-[#6B7280]">
                            <tr>
                                <th className="pb-3 font-bold">Matière</th>
                                <th className="pb-3 font-bold">Exercice</th>
                                <th className="pb-3 font-bold">Score</th>
                                <th className="pb-3 font-bold">Date</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#E5E3FF]">
                            {results.map((result) => (
                                <tr key={result.id}>
                                    <td className="py-3"><SubjectBadge subject={result.subject} /></td>
                                    <td className="max-w-[180px] truncate py-3 font-semibold text-[#1E1B4B]">{result.exercise}</td>
                                    <td className="py-3">
                                        <div className="flex flex-col gap-1">
                                            <span className="font-bold text-[#1E1B4B]">{formatScore(result.score, 20)}</span>
                                            <ScoreBadge score={result.score} />
                                        </div>
                                    </td>
                                    <td className="py-3 text-[#6B7280]">{result.date}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Card>
    );
}
