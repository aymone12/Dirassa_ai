import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { BarChart3, Eye, Play, RotateCcw } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Card from '@/Components/common/Card';
import Button from '@/Components/common/Button';
import SubjectBadge from '@/Components/common/SubjectBadge';
import useI18n from '@/Hooks/useI18n';

function scoreClass(score) {
    if (score >= 14) return 'bg-[#D1FAE5] text-[#047857]';
    if (score >= 7) return 'bg-[#FEF3C7] text-[#B45309]';
    return 'bg-[#FEE2E2] text-[#B91C1C]';
}

function yearLabel(year, t) {
    return year === 'Avant 2020' ? t('before2020') : year;
}

function sessionLabel(session, t) {
    return session === 'normale' ? t('normal') : t('retakeSession');
}

function statusLabel(status, t) {
    return {
        in_progress: t('inProgress'),
        submitted: t('submitted'),
        graded: t('graded'),
    }[status] ?? t('notAttempted');
}

export default function Index({ exams = {}, my_attempts = [], examProfile = null }) {
    const { t } = useI18n();
    const [subject, setSubject] = useState('all');
    const [session, setSession] = useState('normale');
    const [year, setYear] = useState(null);

    const allExams = useMemo(() => Object.values(exams)
        .flatMap((group) => Object.values(group).flat()), [exams]);
    const years = useMemo(() => {
        const available = Array.from(new Set(allExams.map((exam) => Number(exam.year)).filter(Boolean)))
            .sort((a, b) => b - a)
            .map(String);

        return [...available, 'Avant 2020'];
    }, [allExams]);

    useEffect(() => {
        if (!year && years.length > 0) {
            setYear(years[0]);
        }
    }, [year, years]);

    const flatExams = useMemo(() => allExams
        .filter((exam) => subject === 'all' || exam.subject_slug === subject)
        .filter((exam) => exam.session === session)
        .filter((exam) => !year || (year === 'Avant 2020' ? Number(exam.year) < 2020 : String(exam.year) === year)), [allExams, subject, session, year]);
    const subjects = useMemo(() => {
        const bySlug = new Map();

        allExams.forEach((exam) => {
            if (exam.subject_slug && !bySlug.has(exam.subject_slug)) {
                bySlug.set(exam.subject_slug, exam.subject);
            }
        });

        return [
            { key: 'all', label: t('all') },
            ...Array.from(bySlug.entries()).map(([key, label]) => ({ key, label })),
        ];
    }, [allExams, t]);

    const startExam = (exam) => {
        if (!exam.has_pdf) return;

        router.post('/simulateur/start', { exam_id: exam.id });
    };

    return (
        <AppLayout title={t('examSimulatorTitle')}>
            <Head title={`${t('examSimulatorTitle')} — Dirassa AI`} />

            <motion.div initial={{ opacity: 0, y: 18 }} animate={{ opacity: 1, y: 0 }} className="space-y-6">
                <header>
                    <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">{t('examPrepLabel')}</p>
                    <div className="mt-2 flex flex-wrap items-center gap-3">
                        <h1 className="text-4xl font-black text-[#1E1B4B]">{examProfile?.exam_title ?? t('examSimulatorTitle')}</h1>
                        {examProfile?.level_label && (
                            <span className="rounded-full bg-[#EDE9FE] px-4 py-2 text-xs font-black text-[#5B6CF9]">{examProfile.level_label}</span>
                        )}
                    </div>
                    <p className="mt-2 text-sm font-semibold text-[#6B7280]">{examProfile?.welcome_message ?? t('examSimulatorSubtitle')}</p>
                </header>

                <div className="sticky top-20 z-20 space-y-4 rounded-3xl border border-[#E5E3FF] bg-white/95 p-4 shadow-dashboard-sm backdrop-blur">
                    <div className="safe-scroll-x">
                        <div className="flex min-w-max gap-2">
                            {subjects.map((item) => (
                                <button
                                    key={item.key}
                                    type="button"
                                    onClick={() => setSubject(item.key)}
                                    className={`rounded-full px-4 py-2 text-sm font-black transition ${subject === item.key ? 'bg-[#1E1B4B] text-white' : 'bg-[#F8F7FF] text-[#6B7280] hover:text-[#5B6CF9]'}`}
                                >
                                    {item.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <div className="inline-flex rounded-2xl bg-[#F8F7FF] p-1">
                            {['normale', 'rattrapage'].map((item) => (
                                <button
                                    key={item}
                                    type="button"
                                    onClick={() => setSession(item)}
                                    className={`rounded-xl px-4 py-2 text-sm font-black capitalize transition ${session === item ? 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white' : 'text-[#6B7280]'}`}
                                >
                                    {sessionLabel(item, t)}
                                </button>
                            ))}
                        </div>
                        <div className="safe-scroll-x">
                            <div className="flex min-w-max gap-2">
                                {years.map((item) => (
                                    <button
                                        key={item}
                                        type="button"
                                        onClick={() => setYear(item)}
                                        className={`rounded-full px-3 py-2 text-xs font-black transition ${year === item ? 'bg-[#5B6CF9] text-white' : 'bg-[#F8F7FF] text-[#6B7280]'}`}
                                    >
                                        {yearLabel(item, t)}
                                    </button>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>

                <motion.div initial="hidden" animate="show" variants={{ show: { transition: { staggerChildren: 0.06 } } }} className="grid gap-4 xl:grid-cols-2">
                    {flatExams.map((exam) => {
                        const lastAttempt = exam.last_attempt;
                        const attempted = Boolean(lastAttempt);
                        const inProgress = lastAttempt?.status === 'in_progress';
                        const score = lastAttempt?.score_on20;

                        return (
                            <motion.div key={exam.id} variants={{ hidden: { opacity: 0, y: 14 }, show: { opacity: 1, y: 0 } }}>
                                <Card animated={false} className={attempted ? 'border-[#C7D2FE]' : ''}>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-black text-[#1E1B4B]">{exam.year}</span>
                                        <span className="rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black capitalize text-[#5B6CF9]">{sessionLabel(exam.session, t)}</span>
                                        <SubjectBadge subject={exam.subject} />
                                        {inProgress && <span className="rounded-full bg-[#FEF3C7] px-3 py-1 text-xs font-black text-[#B45309]">{t('inProgress')}</span>}
                                        {!exam.has_pdf && <span className="rounded-full bg-[#FFF7ED] px-3 py-1 text-xs font-black text-[#C2410C]">Coming soon</span>}
                                    </div>

                                    <h2 className="mt-4 text-xl font-black text-[#1E1B4B]">
                                        {exam.display_title ?? `BAC ${exam.subject} — ${t('session')} ${sessionLabel(exam.session, t)}`}
                                    </h2>
                                    <p className="mt-2 text-sm text-[#6B7280]">{exam.description}</p>

                                    <div className="mt-5 flex flex-wrap gap-3">
                                        {exam.has_pdf ? (
                                            <a href={exam.exam_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-2 rounded-xl border border-[#E5E3FF] px-4 py-2 text-sm font-black text-[#1E1B4B] hover:bg-[#F8F7FF]">
                                                <Eye size={16} /> {t('viewExam')}
                                            </a>
                                        ) : (
                                            <span className="inline-flex items-center gap-2 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] px-4 py-2 text-sm font-black text-[#C2410C]">
                                                <Eye size={16} /> PDF coming soon
                                            </span>
                                        )}
                                        <Button onClick={() => startExam(exam)} disabled={!exam.has_pdf}>
                                            <Play size={16} /> {inProgress ? t('resume') : t('start')}
                                        </Button>
                                    </div>

                                    {attempted && (
                                        <div className="mt-5 border-t border-[#E5E3FF] pt-4">
                                            <p className="text-sm font-bold text-[#6B7280]">
                                                {t('lastAttempt')}
                                                <span className={`ml-2 rounded-full px-3 py-1 text-xs font-black ${scoreClass(score ?? 0)}`}>
                                                    {score ?? t('inReview')}/20
                                                </span>
                                                <span className="ml-2">{lastAttempt.duration_formatted}</span>
                                            </p>
                                            <div className="mt-3 flex flex-wrap gap-3">
                                                <button type="button" onClick={() => startExam(exam)} disabled={!exam.has_pdf} className="inline-flex items-center gap-2 rounded-xl border border-[#E5E3FF] px-4 py-2 text-sm font-black text-[#1E1B4B] disabled:cursor-not-allowed disabled:opacity-50">
                                                    <RotateCcw size={16} /> {t('retry')}
                                                </button>
                                                <button type="button" onClick={() => router.visit(`/simulateur/resultats/${lastAttempt.id}`)} className="inline-flex items-center gap-2 rounded-xl bg-[#F8F7FF] px-4 py-2 text-sm font-black text-[#5B6CF9]">
                                                    <BarChart3 size={16} /> {t('viewResults')}
                                                </button>
                                            </div>
                                        </div>
                                    )}
                                </Card>
                            </motion.div>
                        );
                    })}
                    {flatExams.length === 0 && (
                        <Card animated={false} className="xl:col-span-2">
                            <p className="text-sm font-bold text-[#6B7280]">
                                No exams match this subject, year, and session yet. Try another filter or check back when more PDFs are added.
                            </p>
                        </Card>
                    )}
                </motion.div>

                <Card animated={false}>
                    <h2 className="text-lg font-black text-[#1E1B4B]">{t('myLastAttempts')}</h2>
                    <div className="safe-scroll-x mt-4">
                        <table className="w-full min-w-[54rem] text-sm">
                            <thead className="text-left text-[#6B7280]">
                                <tr>
                                    <th className="py-3">{t('exam')}</th>
                                    <th className="py-3">{t('date')}</th>
                                    <th className="py-3">{t('score')}</th>
                                    <th className="py-3">{t('duration')}</th>
                                    <th className="py-3">{t('status')}</th>
                                    <th className="py-3">{t('actions')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {my_attempts.map((attempt) => (
                                    <tr key={attempt.id} className="border-t border-[#E5E3FF]">
                                        <td className="py-3 font-bold text-[#1E1B4B]">{attempt.exam?.title}</td>
                                        <td className="py-3 text-[#6B7280]">{attempt.submitted_at ?? attempt.created_at}</td>
                                        <td className="py-3"><span className={`rounded-full px-3 py-1 text-xs font-black ${scoreClass(attempt.score_on20 ?? 0)}`}>{attempt.score_on20 ?? t('inReview')}</span></td>
                                        <td className="py-3 text-[#6B7280]">{attempt.duration_formatted}</td>
                                        <td className="py-3 text-[#6B7280]">{statusLabel(attempt.status, t)}</td>
                                        <td className="py-3"><button type="button" onClick={() => router.visit(`/simulateur/resultats/${attempt.id}`)} className="font-black text-[#5B6CF9]">{t('view')}</button></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Link href="/simulateur/historique" className="mt-4 inline-flex text-sm font-black text-[#5B6CF9]">{t('viewFullHistory')} →</Link>
                </Card>
            </motion.div>
        </AppLayout>
    );
}
