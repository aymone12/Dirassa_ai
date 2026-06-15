import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import { Download, FileText, PlayCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';
import Toast from '@/Components/common/Toast';
import useI18n from '@/Hooks/useI18n';

export default function ExamsIndex() {
    const { t } = useI18n();
    const [tab, setTab] = useState('simulator');
    const [archives, setArchives] = useState([]);
    const [simulators, setSimulators] = useState([]);
    const [examProfile, setExamProfile] = useState(null);
    const [loading, setLoading] = useState(true);
    const [toast, setToast] = useState(null);
    const [year, setYear] = useState('');
    const [session, setSession] = useState('');

    const fetchData = async (params = {}) => {
        setLoading(true);
        setToast(null);

        try {
            const [archiveResponse, simulatorResponse] = await Promise.all([
                axios.get('/api/exams', { params: { year, session, ...params } }),
                axios.get('/api/exam-simulator'),
            ]);
            const archiveData = archiveResponse.data.data ?? {};
            const simulatorData = simulatorResponse.data.data ?? {};
            setArchives(archiveData.exams ?? archiveData ?? []);
            setSimulators(simulatorData.exams ?? simulatorData ?? []);
            setExamProfile(archiveData.profile ?? simulatorData.profile ?? null);
        } catch (error) {
            setToast({ type: 'error', title: t('error'), message: t('loadExamsError') });
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => { fetchData(); }, []);

    const handleFilter = (e) => {
        e.preventDefault();
        fetchData({ year, session });
    };

    const years = Array.from({ length: 10 }, (_, i) => new Date().getFullYear() - i);
    const simulatorsBySubject = simulators.reduce((groups, exam) => {
        const subject = exam.subject || 'Autres';
        return {
            ...groups,
            [subject]: [...(groups[subject] ?? []), exam],
        };
    }, {});

    return (
        <AppLayout title={t('bacExams')}>
            <Head title={`${t('bacExams')} — Dirassa AI`} />

            <div className="mx-auto max-w-7xl space-y-6">
                <div>
                    <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">{t('examPrepLabel')}</p>
                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-black text-[#1E1B4B]">{examProfile?.exam_title ?? t('bacExams')}</h1>
                        {examProfile?.level_label && (
                            <span className="rounded-full bg-[#EDE9FE] px-4 py-2 text-xs font-black text-[#5B6CF9]">
                                {examProfile.level_label}
                            </span>
                        )}
                    </div>
                    <p className="mt-2 text-sm font-semibold text-[#6B7280]">
                        {examProfile?.welcome_message ?? t('bacExamsSubtitle')}
                    </p>
                </div>

                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                <div className="inline-flex rounded-2xl border border-[#E5E3FF] bg-white p-1">
                    {[
                        ['simulator', t('bacSimulator')],
                        ['archives', t('archives')],
                    ].map(([value, label]) => (
                        <button
                            key={value}
                            type="button"
                            onClick={() => setTab(value)}
                            className={`rounded-xl px-5 py-2 text-sm font-bold transition ${tab === value ? 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white' : 'text-[#6B7280] hover:bg-[#F1F0FF]'}`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {loading ? (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {Array.from({ length: 3 }).map((_, index) => <SkeletonCard key={index} lines={5} />)}
                    </div>
                ) : tab === 'simulator' ? (
                    <div className="space-y-6">
                        {simulators.length === 0 && <EmptyState icon={PlayCircle} title={t('noSimulator')} description={examProfile?.academic_level === '1ere_bac' ? 'Les simulations régionales seront ajoutées ici.' : t('simulatorsComingSoon')} />}
                        {Object.entries(simulatorsBySubject).map(([subject, exams]) => (
                            <section key={subject} className="space-y-3">
                                <div className="flex items-center gap-3">
                                    <SubjectBadge subject={subject} />
                                    <h2 className="text-xl font-black text-[#1E1B4B]">{t('simulators')} {subject}</h2>
                                </div>

                                <div className="grid gap-4 lg:grid-cols-2">
                                    {exams.map((exam) => (
                                        <Card key={exam.id} className="flex flex-col justify-between">
                                            <div>
                                                <div className="mb-4 flex items-center justify-between">
                                                    <SubjectBadge subject={exam.subject} />
                                                    <span className="rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black text-[#5B6CF9]">
                                                        {examProfile?.exam_type === 'regionale' ? 'Régional' : 'National'}
                                                    </span>
                                                </div>
                                                <h2 className="text-xl font-black text-[#1E1B4B]">{exam.title}</h2>
                                                <p className="mt-2 text-sm text-[#6B7280]">{exam.description}</p>
                                                <div className="mt-4 grid gap-3 sm:grid-cols-3">
                                                    <div className="rounded-2xl bg-[#F8F7FF] p-3">
                                                        <p className="text-xs text-[#6B7280]">{t('attempts')}</p>
                                                        <p className="font-black text-[#1E1B4B]">{exam.attempts_count}</p>
                                                    </div>
                                                    <div className="rounded-2xl bg-[#F8F7FF] p-3">
                                                        <p className="text-xs text-[#6B7280]">{t('bestScore')}</p>
                                                        <p className="font-black text-[#1E1B4B]">{exam.best_score ? `${exam.best_score} / 20` : '-'}</p>
                                                    </div>
                                                    <div className="rounded-2xl bg-[#F8F7FF] p-3">
                                                        <p className="text-xs text-[#6B7280]">{t('gradingScale')}</p>
                                                        <p className="font-black text-[#1E1B4B]">{exam.total_points} pts</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <Button className="mt-6" onClick={() => router.visit(`/exam-simulator/${exam.id}`)}>
                                                {t('launchSimulator')}
                                            </Button>
                                        </Card>
                                    ))}
                                </div>
                            </section>
                        ))}
                                    </div>
                ) : (
                    <>
                        <form onSubmit={handleFilter} className="flex flex-wrap gap-3">
                            <select value={year} onChange={(e) => setYear(e.target.value)} className="rounded-xl border border-[#E5E3FF] bg-white px-4 py-2 text-sm font-semibold text-[#1E1B4B]">
                                <option value="">{t('allYears')}</option>
                                {years.map((y) => <option key={y} value={y}>{y}</option>)}
                            </select>
                            <select value={session} onChange={(e) => setSession(e.target.value)} className="rounded-xl border border-[#E5E3FF] bg-white px-4 py-2 text-sm font-semibold text-[#1E1B4B]">
                                <option value="">{t('allSessions')}</option>
                                <option value="normale">{t('normalSession')}</option>
                                <option value="rattrapage">{t('retakeSession')}</option>
                            </select>
                            <Button type="submit">{t('filter')}</Button>
                        </form>

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {archives.length === 0 && <EmptyState icon={FileText} title={t('noExamFound')} description={examProfile?.academic_level === '1ere_bac' ? 'Aucun sujet régional ne correspond à vos filtres.' : t('changeFiltersArchives')} />}
                            {archives.map((exam) => (
                                <Card key={exam.id}>
                                    <div className="mb-4 flex items-center justify-between">
                                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EDE9FE] text-[#5B6CF9]">
                                            <FileText size={18} />
                                        </div>
                                        <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-bold text-[#6B7280]">{exam.exam_year}</span>
                                    </div>
                                    <h2 className="font-black text-[#1E1B4B]">{exam.title}</h2>
                                    <p className="mt-2 text-sm text-[#6B7280]">{exam.description}</p>
                                    <div className="mt-3 flex flex-wrap gap-2">
                                        <SubjectBadge subject={exam.subject?.name ?? exam.subject} />
                                        <span className="rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black capitalize text-[#5B6CF9]">{exam.exam_type}</span>
                                        <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-black text-[#6B7280]">{exam.session}</span>
                                    </div>
                                    <a href={`/api/exams/${exam.id}`} target="_blank" rel="noreferrer" className="mt-5 inline-flex items-center gap-2 text-sm font-black text-[#5B6CF9]">
                                        <Download size={14} /> {t('download')}
                                    </a>
                                </Card>
                            ))}
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
