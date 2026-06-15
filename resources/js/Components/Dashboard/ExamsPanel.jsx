// resources/js/Components/Dashboard/ExamsPanel.jsx - Available Bac exams preview.

import { FileText } from 'lucide-react';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';

export default function ExamsPanel({ exams = [], examProfile = null, loading = false, error = null }) {
    if (loading) return <SkeletonCard lines={4} />;
    const isRegional = examProfile?.academic_level === '1ere_bac';

    return (
        <Card>
            <div className="mb-5 flex items-center justify-between">
                <div>
                    <h2 className="text-lg font-bold text-[#1E1B4B]">{examProfile?.exam_title ?? 'Examens Bac disponibles'}</h2>
                    {examProfile?.level_label && <p className="mt-1 text-xs font-black text-[#5B6CF9]">{examProfile.level_label}</p>}
                </div>
                <a href="/exams" className="text-sm font-bold text-[#5B6CF9]">Explorer</a>
            </div>

            {error && <EmptyState icon={FileText} title="Examens indisponibles" description={error} />}

            {!error && exams.length === 0 && (
                <EmptyState icon={FileText} title="Aucun examen" description={isRegional ? 'Les examens régionaux seront ajoutés ici.' : 'Les examens nationaux seront ajoutés ici.'} />
            )}

            {!error && exams.length > 0 && (
                <div className="grid gap-3 sm:grid-cols-2">
                    {exams.slice(0, 2).map((exam) => (
                        <article key={exam.id} className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4">
                            <div className="mb-3 flex items-center gap-2">
                                <span className="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-[#5B6CF9]">{exam.year}</span>
                                <span className="rounded-full bg-white px-2.5 py-1 text-xs font-bold capitalize text-[#6B7280]">{exam.examType}</span>
                                <SubjectBadge subject={exam.subject} />
                            </div>
                            <h3 className="font-bold text-[#1E1B4B]">{exam.title}</h3>
                            <p className="mt-1 text-sm text-[#6B7280]">{exam.session}</p>
                            <a href={exam.downloadUrl} className="mt-4 inline-flex text-sm font-bold text-[#5B6CF9]">
                                Télécharger →
                            </a>
                        </article>
                    ))}
                </div>
            )}
        </Card>
    );
}
