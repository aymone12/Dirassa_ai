// resources/js/Pages/App/Dashboard.jsx - Premium authenticated dashboard page.

import { Head, Link, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { BarChart3, BookOpenCheck, Clock3, Flame, Sparkles, Target, Trophy } from 'lucide-react';
import { useMemo } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import CurrentCourses from '@/Components/Dashboard/CurrentCourses';
import ExamsPanel from '@/Components/Dashboard/ExamsPanel';
import NotificationsPanel from '@/Components/Dashboard/NotificationsPanel';
import RecentResults from '@/Components/Dashboard/RecentResults';
import SubjectDonutChart from '@/Components/Dashboard/SubjectDonutChart';
import TodayPlan from '@/Components/Dashboard/TodayPlan';
import TopStudentsTable from '@/Components/Dashboard/TopStudentsTable';
import { StatCard } from '@/Components/common';
import { containerVariants, pageVariants } from '@/animations/variants';
import useI18n from '@/Hooks/useI18n';
import { renderCourses } from '@/lib/getCourses';

const statIcons = {
    score: BarChart3,
    time: Clock3,
    courses: BookOpenCheck,
    readiness: Target,
};

export default function Dashboard() {
    const { dashboard = {}, auth = {} } = usePage().props;
    const { t } = useI18n();
    const loading = dashboard.loading ?? false;
    const error = dashboard.error ?? null;
    const stats = dashboard.stats ?? {};
    const subjectChart = dashboard.subjectChart ?? { total: 0, data: [] };
    const dailyMission = dashboard.dailyMission ?? {};
    const coachRecommendation = dashboard.coachRecommendation ?? {};
    const userEmail = auth?.user?.email;
    const officialCourseEmbeds = useMemo(() => renderCourses(userEmail), [userEmail]);
    const xpProgress = stats.nextLevelPoints > 0
        ? Math.min(100, Math.round(((stats.totalPoints ?? 0) / stats.nextLevelPoints) * 100))
        : 0;
    const localizeMetricCopy = (value) => String(value ?? '')
        .replace('cette semaine', t('thisWeek'))
        .replace("aujourd'hui", t('today'))
        .replace('aujourd’hui', t('today'));

    const statCards = [
        {
            key: 'score',
            value: stats.globalScore ?? '0 / 20',
            label: t('generalAverage'),
            icon: statIcons.score,
            iconBg: 'bg-[#EDE9FE] text-[#8B5CF6]',
            trend: 'up',
            trendLabel: localizeMetricCopy(stats.scoreTrend ?? '+0 cette semaine'),
        },
        {
            key: 'time',
            value: stats.studyTime ?? '0h',
            label: t('studyTime'),
            icon: statIcons.time,
            iconBg: 'bg-[#DBEAFE] text-[#1D4ED8]',
            trend: 'up',
            trendLabel: localizeMetricCopy(stats.todayStudy ?? '0h aujourd’hui'),
        },
        {
            key: 'courses',
            value: stats.completedCourses ?? '0 / 0',
            label: t('completedCourses'),
            icon: statIcons.courses,
            iconBg: 'bg-[#CCFBF1] text-[#0F766E]',
            progress: stats.courseProgress ?? 0,
        },
        {
            key: 'readiness',
            value: `${stats.bacReadiness ?? 0}%`,
            label: t('bacReadiness'),
            icon: statIcons.readiness,
            iconBg: 'bg-[#FEF3C7] text-[#B45309]',
            ringPercent: stats.bacReadiness ?? 0,
        },
    ];

    return (
        <AppLayout title={t('dashboardTitle')}>
            <Head title={`${t('dashboardTitle')} — Dirassa AI`} />

            <motion.div
                variants={pageVariants}
                initial="initial"
                animate="animate"
                className="min-w-0 space-y-6"
            >
                <motion.section
                    variants={containerVariants}
                    initial="initial"
                    animate="animate"
                    className="overflow-hidden rounded-[2rem] border border-[#E5EDF7] bg-white p-6 text-[#10131A] shadow-dashboard-md"
                >
                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(320px,0.8fr)]">
                        <div>
                            <div className="mb-4 inline-flex items-center gap-2 rounded-full border border-[#B8DCFF] bg-[#EAF4FF] px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">
                                <Sparkles size={15} /> {t('dashboardHeroBadge')}
                            </div>
                            <h1 className="max-w-3xl text-3xl font-black tracking-tight md:text-4xl">
                                {t('dashboardHeroTitle')}
                            </h1>
                            <p className="mt-3 max-w-2xl text-sm font-semibold leading-6 text-[#6B7280]">
                                {t('dashboardHeroSubtitle')}
                            </p>

                            <div className="mt-6 grid gap-3 sm:grid-cols-3">
                                <div className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                    <p className="text-xs font-bold uppercase tracking-wider text-[#6B7280]">{t('bacReadiness')}</p>
                                    <p className="mt-2 text-3xl font-black text-[#10131A]">{stats.bacReadiness ?? 0}%</p>
                                    <p className="mt-1 text-xs font-semibold text-[#2D8FFF]">{coachRecommendation.status ?? 'Ready'}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                    <div className="flex items-center gap-2 text-[#2D8FFF]">
                                        <Flame size={16} />
                                        <p className="text-xs font-bold uppercase tracking-wider">Streak</p>
                                    </div>
                                    <p className="mt-2 text-3xl font-black text-[#10131A]">{stats.streakDays ?? 0} j</p>
                                    <p className="mt-1 text-xs font-semibold text-[#6B7280]">{t('dailyReturnGoal')}</p>
                                </div>
                                <div className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                    <div className="flex items-center gap-2 text-[#2D8FFF]">
                                        <Trophy size={16} />
                                        <p className="text-xs font-bold uppercase tracking-wider">Niveau {stats.level ?? 1}</p>
                                    </div>
                                    <p className="mt-2 text-3xl font-black text-[#10131A]">{stats.totalPoints ?? 0} XP</p>
                                    <div className="mt-2 h-2 rounded-full bg-[#E5EDF7]">
                                        <div className="h-2 rounded-full bg-[#2D8FFF]" style={{ width: `${xpProgress}%` }} />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="rounded-[1.5rem] border border-[#E5EDF7] bg-gradient-to-br from-[#F7FAFF] to-white p-5 text-[#10131A] shadow-dashboard-sm">
                            <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{dailyMission.title ?? 'Mission du jour'}</p>
                            <h2 className="mt-2 text-2xl font-black">{dailyMission.action ?? 'Étudier 30 minutes'}</h2>
                            <p className="mt-2 text-sm font-semibold leading-6 text-[#6B7280]">{dailyMission.description ?? coachRecommendation.message}</p>
                            <div className="mt-4 rounded-2xl border border-[#E5EDF7] bg-white p-4">
                                <p className="text-xs font-black uppercase tracking-wider text-[#6B7280]">{t('aiCoachLabel')}</p>
                                <p className="mt-1 font-black text-[#10131A]">{coachRecommendation.title ?? 'Continue ton parcours BAC SVT'}</p>
                                <p className="mt-1 text-sm text-[#6B7280]">{coachRecommendation.message ?? 'Termine une leçon, valide le quiz, puis résous des exercices.'}</p>
                            </div>
                            <Link href={dailyMission.href ?? '/planner'} className="mt-4 inline-flex w-full items-center justify-center rounded-2xl bg-[#2D8FFF] px-5 py-3 text-sm font-black text-white transition hover:brightness-110">
                                {t('startNow')} · {dailyMission.reward ?? '+25 XP'}
                            </Link>
                        </div>
                    </div>
                </motion.section>

                {officialCourseEmbeds && (
                    <section className="rounded-[2rem] border border-[#E5EDF7] bg-white p-6 shadow-dashboard-sm">
                        <div className="mb-5">
                            <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">Official BAC Videos</p>
                            <h2 className="mt-2 text-2xl font-black text-[#1E1B4B]">Your exam subjects</h2>
                            <p className="mt-2 text-sm font-semibold text-[#6B7280]">
                                Videos are mapped from your demo account level and only verified videos are displayed.
                            </p>
                        </div>
                        <div
                            className="grid gap-4 [&_iframe]:aspect-video [&_iframe]:h-auto [&_iframe]:w-full [&_iframe]:rounded-2xl [&_iframe]:border [&_iframe]:border-[#E5EDF7] sm:grid-cols-2 xl:grid-cols-3"
                            dangerouslySetInnerHTML={{ __html: officialCourseEmbeds }}
                        />
                    </section>
                )}

                <motion.section
                    variants={containerVariants}
                    initial="initial"
                    animate="animate"
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 ultra:grid-cols-4"
                >
                    {statCards.map((stat) => (
                        <StatCard
                            key={stat.key}
                            value={stat.value}
                            label={stat.label}
                            icon={stat.icon}
                            iconBg={stat.iconBg}
                            trend={stat.trend}
                            trendLabel={stat.trendLabel}
                            progress={stat.progress}
                            ringPercent={stat.ringPercent}
                        />
                    ))}
                </motion.section>

                <section className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <CurrentCourses courses={dashboard.currentCourses ?? []} loading={loading} error={error} />
                    <TodayPlan sessions={dashboard.todayPlan?.sessions ?? []} total={dashboard.todayPlan?.total} loading={loading} error={error} />
                </section>

                <section className="grid min-w-0 gap-6 xl:grid-cols-2">
                    <SubjectDonutChart data={subjectChart.data} total={subjectChart.total} loading={loading} error={error} />
                    <RecentResults results={dashboard.recentResults ?? []} loading={loading} error={error} />
                </section>

                <TopStudentsTable students={dashboard.topStudents ?? []} loading={loading} error={error} />

                <section className="grid min-w-0 gap-6 xl:grid-cols-2">
                    <NotificationsPanel notifications={dashboard.notifications ?? []} loading={loading} error={error} />
                    <ExamsPanel exams={dashboard.exams ?? []} examProfile={dashboard.examProfile} loading={loading} error={error} />
                </section>
            </motion.div>
        </AppLayout>
    );
}
