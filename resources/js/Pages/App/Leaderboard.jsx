// resources/js/Pages/App/Leaderboard.jsx - Premium leaderboard page.

import { Head, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Crown, Trophy } from 'lucide-react';
import { useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Card from '@/Components/common/Card';
import EmptyState from '@/Components/common/EmptyState';
import SkeletonCard from '@/Components/common/SkeletonCard';
import SubjectBadge from '@/Components/common/SubjectBadge';
import { formatScore } from '@/utils/scoreLabel';

const cities = ['Toutes les villes', 'Casablanca', 'Rabat', 'Fès', 'Marrakech', 'Tanger', 'Agadir', 'Oujda', 'Meknès'];
const subjects = ['Global', 'SVT', 'PC', 'Math'];
const periods = [
    { value: 'semaine', label: 'Cette semaine' },
    { value: 'mois', label: 'Ce mois' },
    { value: 'tout', label: 'Tout le temps' },
];

function scoreClass(score) {
    if (score >= 14) return 'bg-[#D1FAE5] text-[#047857]';
    if (score >= 10) return 'bg-[#FEF3C7] text-[#B45309]';
    return 'bg-[#FEE2E2] text-[#B91C1C]';
}

function LeaderAvatar({ student, size = 'h-12 w-12' }) {
    return (
        <div className={`flex ${size} items-center justify-center rounded-full bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-sm font-black text-white shadow-dashboard-sm`}>
            {student.initials}
        </div>
    );
}

function Podium({ leaders }) {
    const top3 = leaders.slice(0, 3);
    const podiumOrder = [1, 0, 2];
    const heights = ['h-32', 'h-24', 'h-20'];

    return (
        <Card>
            <div className="mb-6 text-center">
                <h2 className="text-xl font-black text-[#1E1B4B]">Podium de la semaine</h2>
                <p className="text-sm text-[#6B7280]">Les élèves les plus réguliers sur Dirassa AI</p>
            </div>
            <div className="flex items-end justify-center gap-2 overflow-hidden pt-6 sm:gap-4">
                {podiumOrder.map((position, displayIndex) => {
                    const student = top3[position];
                    if (!student) return null;
                    const isFirst = position === 0;

                    return (
                        <motion.div
                            key={student.rank}
                            initial={{ opacity: 0, y: 100 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ delay: displayIndex * 0.12, duration: 0.45, ease: 'easeOut' }}
                            className={`flex flex-1 flex-col items-center ${isFirst ? 'order-2' : position === 1 ? 'order-1' : 'order-3'}`}
                        >
                            {isFirst && <Crown className="mb-2 text-[#F59E0B]" size={30} fill="#F59E0B" />}
                            <LeaderAvatar student={student} size={isFirst ? 'h-16 w-16' : 'h-12 w-12'} />
                            <p className="mt-3 max-w-28 truncate text-center text-sm font-bold text-[#1E1B4B]">{student.name}</p>
                            <p className="text-xs font-semibold text-[#6B7280]">{student.city}</p>
                            <p className="mt-1 text-sm font-black text-[#5B6CF9]">{student.points} pts</p>
                            <div className={`mt-4 flex w-full max-w-32 items-start justify-center rounded-t-3xl bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] pt-4 text-fluid-lg font-black text-white ${heights[position]}`}>
                                #{student.rank}
                            </div>
                        </motion.div>
                    );
                })}
            </div>
        </Card>
    );
}

export default function Leaderboard() {
    const { leaderboard = {} } = usePage().props;
    const [period, setPeriod] = useState('semaine');
    const [city, setCity] = useState('Toutes les villes');
    const [subject, setSubject] = useState('Global');
    const loading = leaderboard.loading ?? false;
    const error = leaderboard.error ?? null;

    const filteredLeaders = useMemo(() => {
        return (leaderboard.students ?? []).filter((student) => {
            const cityMatch = city === 'Toutes les villes' || student.city === city;
            const subjectMatch = subject === 'Global' || student.subject === subject;
            return cityMatch && subjectMatch && student.periods?.includes(period);
        });
    }, [leaderboard.students, period, city, subject]);

    return (
        <AppLayout title="Classement">
            <Head title="Classement — Dirassa AI" />

            <div className="min-w-0 space-y-6">
                <div>
                    <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">Leaderboard</p>
                    <h1 className="mt-2 text-3xl font-black text-[#1E1B4B]">Classement des élèves</h1>
                    <p className="mt-2 text-sm text-[#6B7280]">Compare ta progression et garde ton streak actif chaque semaine.</p>
                </div>

                {loading ? (
                    <SkeletonCard lines={8} />
                ) : error ? (
                    <EmptyState icon={Trophy} title="Classement indisponible" description={error} />
                ) : (
                    <>
                        <Podium leaders={filteredLeaders} />

                        <Card>
                            <div className="grid gap-3 lg:grid-cols-3">
                                <select value={period} onChange={(event) => setPeriod(event.target.value)} className="rounded-xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm font-semibold text-[#1E1B4B]">
                                    {periods.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                                </select>
                                <select value={city} onChange={(event) => setCity(event.target.value)} className="rounded-xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm font-semibold text-[#1E1B4B]">
                                    {cities.map((option) => <option key={option} value={option}>{option}</option>)}
                                </select>
                                <select value={subject} onChange={(event) => setSubject(event.target.value)} className="rounded-xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm font-semibold text-[#1E1B4B]">
                                    {subjects.map((option) => <option key={option} value={option}>{option}</option>)}
                                </select>
                            </div>
                        </Card>

                        <div className="rounded-2xl border border-[#DDD6FE] bg-[#EDE9FE] px-5 py-4 text-sm font-bold text-[#5B6CF9]">
                            {leaderboard.currentRank ? `Tu es classé #${leaderboard.currentRank}. Continue tes exercices pour monter dans le top 30.` : 'Ton classement apparaîtra après tes premières activités notées.'}
                        </div>

                        <Card>
                            {filteredLeaders.length === 0 ? (
                                <EmptyState icon={Trophy} title="Aucun élève trouvé" description="Change les filtres pour afficher le classement." />
                            ) : (
                                <div className="safe-scroll-x">
                                    <table className="min-w-[56rem] w-full text-left text-sm">
                                        <thead className="text-xs uppercase text-[#6B7280]">
                                            <tr>
                                                <th className="pb-3 font-bold">#</th>
                                                <th className="pb-3 font-bold">Étudiant</th>
                                                <th className="pb-3 font-bold">Ville</th>
                                                <th className="pb-3 font-bold">Score/20</th>
                                                <th className="pb-3 font-bold">Exercices</th>
                                                <th className="pb-3 font-bold">🔥 Streak</th>
                                                <th className="pb-3 font-bold">Points</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[#E5E3FF]">
                                            {filteredLeaders.map((student) => (
                                                <tr key={student.rank} className={student.isCurrent ? 'border-l-4 border-[#5B6CF9] bg-indigo-50' : ''}>
                                                    <td className="py-4 pl-3 font-black text-[#1E1B4B]">#{student.rank}</td>
                                                    <td className="py-4">
                                                        <div className="flex items-center gap-3">
                                                            <LeaderAvatar student={student} size="h-10 w-10" />
                                                            <div className="min-w-0">
                                                                <p className="max-w-56 truncate font-bold text-[#1E1B4B]">{student.name}{student.isCurrent ? ' (toi)' : ''}</p>
                                                                <SubjectBadge subject={student.subject} />
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="py-4 font-semibold text-[#6B7280]">{student.city}</td>
                                                    <td className="py-4">
                                                        <span className={`rounded-full px-3 py-1 text-xs font-black ${scoreClass(student.score)}`}>{formatScore(student.score, 20)}</span>
                                                    </td>
                                                    <td className="py-4 font-semibold text-[#6B7280]">{student.exercises}</td>
                                                    <td className="py-4 font-bold text-[#F59E0B]">{student.streak} jours</td>
                                                    <td className="py-4 font-black text-[#5B6CF9]">{student.points}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
