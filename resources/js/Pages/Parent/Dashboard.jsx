// resources/js/Pages/Parent/Dashboard.jsx - Famille plan parent monitoring portal.

import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { AlertTriangle, BarChart3, CalendarX, Clock3, Target, Users } from 'lucide-react';
import { useState } from 'react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import Toast from '@/Components/common/Toast';
import useI18n from '@/Hooks/useI18n';

function MetricCard({ icon: Icon, label, value, helper }) {
    return (
        <Card>
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="text-sm font-semibold text-[#6B7280]">{label}</p>
                    <p className="mt-2 text-2xl font-black text-[#1E1B4B]">{value}</p>
                    {helper && <p className="mt-1 text-xs font-semibold text-[#6B7280]">{helper}</p>}
                </div>
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#EDE9FE] text-[#5B6CF9]">
                    <Icon size={20} />
                </div>
            </div>
        </Card>
    );
}

export default function ParentDashboard() {
    const { parentDashboard = {} } = usePage().props;
    const { t } = useI18n();
    const [goals, setGoals] = useState(parentDashboard.goals ?? {});
    const [toast, setToast] = useState(null);
    const metrics = parentDashboard.metrics ?? {};
    const selected = parentDashboard.selectedStudent;

    const updateGoal = (field, value) => setGoals((current) => ({ ...current, [field]: value }));

    const saveGoals = async (event) => {
        event.preventDefault();
        setToast(null);

        try {
            await axios.patch(`/api/parent/students/${selected.id}/goals`, {
                weekly_study_minutes: Number(goals.weekly_study_minutes ?? 0),
                minimum_average_score: Number(goals.minimum_average_score ?? 0),
                weekly_exercises_target: Number(goals.weekly_exercises_target ?? 0),
                alert_on_inactivity: Boolean(goals.alert_on_inactivity),
            });
            setToast({ type: 'success', title: t('goalsSaved'), message: t('parentGoalsUpdated') });
        } catch (error) {
            setToast({ type: 'error', title: t('error'), message: t('saveGoalsError') });
        }
    };

    return (
        <AppLayout title={t('parentDashboard')}>
            <Head title={`${t('parentDashboard')} — Dirassa AI`} />

            <div className="min-w-0 space-y-6">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div>
                        <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">{t('familyPlan')}</p>
                        <h1 className="mt-2 text-3xl font-black text-[#1E1B4B]">{t('parentDashboard')}</h1>
                        <p className="mt-2 text-sm text-[#6B7280]">{t('parentDashboardSubtitle')}</p>
                    </div>

                    {parentDashboard.children?.length > 1 && (
                        <select
                            value={selected?.id ?? ''}
                            onChange={(event) => router.visit(`/parent/dashboard?student_id=${event.target.value}`)}
                            className="rounded-2xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm font-bold text-[#1E1B4B]"
                        >
                            {parentDashboard.children.map((child) => (
                                <option key={child.id} value={child.id}>{child.name}</option>
                            ))}
                        </select>
                    )}
                </div>

                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                {parentDashboard.empty ? (
                    <EmptyState icon={Users} title={t('noLinkedStudent')} description={t('linkStudentToParent')} />
                ) : (
                    <>
                        <Card className="bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white">
                            <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                                <div>
                                    <p className="text-sm font-semibold text-white/80">{t('trackedStudent')}</p>
                                    <h2 className="mt-1 text-2xl font-black">{selected.name}</h2>
                                    <p className="mt-1 text-sm text-white/80">{selected.school ?? t('schoolMissing')} · {selected.city ?? t('cityMissing')} · {selected.level}</p>
                                </div>
                                {metrics.inactive48h && (
                                    <div className="rounded-2xl bg-white/15 px-4 py-3 text-sm font-bold">
                                        <AlertTriangle className="mr-2 inline" size={16} />
                                        {t('inactive48h')}
                                    </div>
                                )}
                            </div>
                        </Card>

                        <section className="responsive-grid">
                            <MetricCard icon={Clock3} label={t('weeklyStudyTime')} value={metrics.weeklyStudyTime ?? '0min'} helper={t('minutesVsLastWeek', { minutes: metrics.studyTrendMinutes ?? 0 })} />
                            <MetricCard icon={BarChart3} label={t('averageScore')} value={`${metrics.averageScore ?? 0} / 20`} helper={t('calculatedFromExercises')} />
                            <MetricCard icon={Target} label={t('bacReadiness')} value={`${metrics.readiness ?? 0}%`} helper={t('realStudentReadiness')} />
                            <MetricCard icon={CalendarX} label={t('missedSessions')} value={metrics.missedSessions?.length ?? 0} helper={t('fromStudyPlanner')} />
                        </section>

                        <section className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                            <Card>
                                <div className="mb-5">
                                    <h2 className="text-lg font-black text-[#1E1B4B]">{t('weeklyProgress')}</h2>
                                    <p className="text-sm text-[#6B7280]">{t('weeklyProgressBody')}</p>
                                </div>
                                <div className="h-[clamp(16rem,34vw,18rem)] min-w-0">
                                    <ResponsiveContainer width="100%" height="100%">
                                        <BarChart data={metrics.weeklyProgress ?? []} margin={{ top: 8, right: 8, bottom: 8, left: -12 }}>
                                            <CartesianGrid strokeDasharray="3 3" vertical={false} />
                                            <XAxis dataKey="label" tickLine={false} axisLine={false} />
                                            <YAxis tickLine={false} axisLine={false} />
                                            <Tooltip />
                                            <Bar dataKey="studyMinutes" name={t('minutesStudied')} fill="#5B6CF9" radius={[8, 8, 0, 0]} />
                                            <Bar dataKey="exercises" name={t('exercises')} fill="#8B5CF6" radius={[8, 8, 0, 0]} />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </div>
                            </Card>

                            <Card>
                                <h2 className="text-lg font-black text-[#1E1B4B]">{t('parentGoals')}</h2>
                                <form onSubmit={saveGoals} className="mt-5 space-y-4">
                                    <label className="block">
                                        <span className="text-sm font-bold text-[#6B7280]">{t('weeklyStudyMinutes')}</span>
                                        <input type="number" min="0" max="3000" value={goals.weekly_study_minutes ?? 0} onChange={(event) => updateGoal('weekly_study_minutes', event.target.value)} className="mt-2 w-full rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold text-[#1E1B4B]" />
                                    </label>
                                    <label className="block">
                                        <span className="text-sm font-bold text-[#6B7280]">{t('minimumScore')}</span>
                                        <input type="number" min="0" max="20" value={goals.minimum_average_score ?? 0} onChange={(event) => updateGoal('minimum_average_score', event.target.value)} className="mt-2 w-full rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold text-[#1E1B4B]" />
                                    </label>
                                    <label className="block">
                                        <span className="text-sm font-bold text-[#6B7280]">{t('weeklyExercises')}</span>
                                        <input type="number" min="0" max="300" value={goals.weekly_exercises_target ?? 0} onChange={(event) => updateGoal('weekly_exercises_target', event.target.value)} className="mt-2 w-full rounded-xl border border-[#E5E3FF] px-4 py-3 text-sm font-bold text-[#1E1B4B]" />
                                    </label>
                                    <label className="flex items-center gap-3 text-sm font-bold text-[#1E1B4B]">
                                        <input type="checkbox" checked={Boolean(goals.alert_on_inactivity)} onChange={(event) => updateGoal('alert_on_inactivity', event.target.checked)} className="rounded border-[#E5E3FF] text-[#5B6CF9]" />
                                        {t('alertAfterInactivity')}
                                    </label>
                                    <Button type="submit" className="w-full">{t('saveGoals')}</Button>
                                </form>
                            </Card>
                        </section>

                        <section className="grid min-w-0 gap-6 xl:grid-cols-2">
                            <Card>
                                <h2 className="mb-5 text-lg font-black text-[#1E1B4B]">{t('scoresBySubject')}</h2>
                                {metrics.subjectScores?.length ? (
                                    <div className="space-y-3">
                                        {metrics.subjectScores.map((subject) => (
                                            <div key={subject.subject} className="rounded-2xl border border-[#E5E3FF] p-4">
                                                <div className="flex items-center justify-between">
                                                    <p className="font-black text-[#1E1B4B]">{subject.subject}</p>
                                                    <p className="text-sm font-black text-[#5B6CF9]">{subject.averageScore} / 20</p>
                                                </div>
                                                <p className="mt-1 text-xs font-semibold text-[#6B7280]">{t('gradedExercises', { count: subject.attempts })}</p>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <EmptyState icon={BarChart3} title={t('noScore')} description={t('scoresAppearAfterExercises')} />
                                )}
                            </Card>

                            <Card>
                                <h2 className="mb-5 text-lg font-black text-[#1E1B4B]">{t('missedSessionsAndActivity')}</h2>
                                <div className="space-y-3">
                                    {(metrics.missedSessions ?? []).map((session) => (
                                        <div key={session.id} className="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4">
                                            <p className="font-black text-[#92400E]">{session.subject} · {session.slot}</p>
                                            <p className="mt-1 text-xs font-semibold text-[#B45309]">{session.scheduledAt}</p>
                                        </div>
                                    ))}
                                    {(metrics.recentActivity ?? []).map((activity) => (
                                        <div key={activity.id} className="rounded-2xl border border-[#E5E3FF] p-4">
                                            <p className="font-black text-[#1E1B4B]">{activity.label}</p>
                                            <p className="mt-1 text-xs font-semibold text-[#6B7280]">{activity.duration} · {activity.time}</p>
                                        </div>
                                    ))}
                                    {(metrics.missedSessions ?? []).length === 0 && (metrics.recentActivity ?? []).length === 0 && (
                                        <EmptyState icon={Clock3} title={t('noActivity')} description={t('studentActivityWillAppear')} />
                                    )}
                                </div>
                            </Card>
                        </section>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
