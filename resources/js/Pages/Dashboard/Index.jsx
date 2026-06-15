import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { BookOpen, CheckCircle, Star, Trophy, Atom } from 'lucide-react';
import axios from 'axios';
import AppLayout from '../../Components/Layout/AppLayout';
import MetricCard from '../../Components/UI/MetricCard';

export default function Dashboard() {
    const [stats, setStats]     = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        axios.get('/api/dashboard/stats')
            .then((r) => setStats(r.data.data))
            .catch(() => {})
            .finally(() => setLoading(false));
    }, []);

    return (
        <AppLayout title="Tableau de bord">
            <Head title="Tableau de bord — Dirassa AI" />

            <div className="mx-auto max-w-5xl space-y-6">
                {/* Welcome */}
                <div>
                    <h2 className="text-xl font-bold text-white">
                        Bonjour{stats?.student?.full_name ? `, ${stats.student.full_name.split(' ')[0]}` : ''} 👋
                    </h2>
                    <p className="text-sm text-[#6B6B7A]">
                        Continue ta préparation BAC SVT — chaque action doit améliorer ton résultat.
                    </p>
                </div>

                {/* Metrics */}
                {loading ? (
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        {[...Array(4)].map((_, i) => (
                            <div key={i} className="h-24 animate-pulse rounded-2xl bg-[#16161F]" />
                        ))}
                    </div>
                ) : stats ? (
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <MetricCard
                            icon={BookOpen}
                            label="Exercices tentés"
                            value={stats.total_exercises}
                            color="#7C6AF7"
                        />
                        <MetricCard
                            icon={CheckCircle}
                            label="Taux de réussite"
                            value={`${stats.accuracy_rate}%`}
                            color="#22C55E"
                        />
                        <MetricCard
                            icon={Star}
                            label="Points totaux"
                            value={stats.total_points}
                            color="#F5A623"
                        />
                        <MetricCard
                            icon={Trophy}
                            label="Classement national"
                            value={`#${stats.national_rank}`}
                            color="#00D4AA"
                        />
                    </div>
                ) : null}

                {/* Quick actions */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Link
                        href="/courses"
                        className="flex items-center gap-4 rounded-2xl border border-white/6 bg-[#16161F] p-5 hover:border-[#7C6AF7]/40 hover:bg-[#7C6AF7]/5 transition-all"
                    >
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#7C6AF7]/20">
                            <Atom size={20} className="text-[#7C6AF7]" strokeWidth={1.5} />
                        </div>
                        <div>
                            <p className="text-sm font-semibold text-white">Parcours BAC SVT</p>
                            <p className="text-xs text-[#6B6B7A]">1ère année & 2ème année</p>
                        </div>
                    </Link>

                    <Link
                        href="/exercises"
                        className="flex items-center gap-4 rounded-2xl border border-white/6 bg-[#16161F] p-5 hover:border-[#F5A623]/40 hover:bg-[#F5A623]/5 transition-all"
                    >
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F5A623]/20">
                            <BookOpen size={20} className="text-[#F5A623]" strokeWidth={1.5} />
                        </div>
                        <div>
                            <p className="text-sm font-semibold text-white">S'entraîner</p>
                            <p className="text-xs text-[#6B6B7A]">Exercices & QCM</p>
                        </div>
                    </Link>

                    <Link
                        href="/homework"
                        className="flex items-center gap-4 rounded-2xl border border-white/6 bg-[#16161F] p-5 hover:border-[#00D4AA]/40 hover:bg-[#00D4AA]/5 transition-all"
                    >
                        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#00D4AA]/20">
                            <Star size={20} className="text-[#00D4AA]" strokeWidth={1.5} />
                        </div>
                        <div>
                            <p className="text-sm font-semibold text-white">Aide IA</p>
                            <p className="text-xs text-[#6B6B7A]">Pose ta question</p>
                        </div>
                    </Link>
                </div>

                {/* Recent results */}
                {stats?.recent_results?.length > 0 && (
                    <div className="rounded-2xl border border-white/6 bg-[#16161F] p-5">
                        <h3 className="mb-4 text-sm font-semibold text-white">Derniers résultats</h3>
                        <div className="space-y-2">
                            {stats.recent_results.map((result) => (
                                <div
                                    key={result.id}
                                    className="flex items-center gap-3 rounded-xl bg-[#111118] px-4 py-3"
                                >
                                    <div
                                        className={`h-2 w-2 rounded-full ${
                                            result.is_correct ? 'bg-[#22C55E]' : 'bg-[#EF4444]'
                                        }`}
                                    />
                                    <p className="flex-1 truncate text-sm text-[#F0EEE8]">
                                        {result.exercise?.course?.title ?? 'Exercice'}
                                    </p>
                                    <span
                                        className={`text-xs font-semibold ${
                                            result.is_correct ? 'text-[#22C55E]' : 'text-[#EF4444]'
                                        }`}
                                    >
                                        {result.is_correct ? `+${result.points_earned} pts` : '0 pt'}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
