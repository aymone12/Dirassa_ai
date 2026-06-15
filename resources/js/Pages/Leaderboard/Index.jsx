import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Crown, Trophy } from 'lucide-react';
import axios from 'axios';
import AppLayout from '../../Components/Layout/AppLayout';

const RANK_COLORS = ['#F5A623', '#A0AEC0', '#C05621'];
const RANK_ICONS  = ['🥇', '🥈', '🥉'];

function Podium({ leaders }) {
    const top3 = leaders.slice(0, 3);
    const order = [1, 0, 2];

    return (
        <div className="flex items-end justify-center gap-4 pt-6 pb-2">
            {order.map((i) => {
                const l = top3[i];
                if (!l) return null;
                return (
                    <div key={l.rank} className={`flex flex-col items-center ${i === 0 ? 'order-2' : ''}`}>
                        <span className="mb-1 text-2xl">{RANK_ICONS[i]}</span>
                        <div
                            className={`flex h-12 w-12 items-center justify-center rounded-full border-2 text-lg font-bold ${
                                i === 0 ? 'border-[#F5A623] bg-[#F5A623]/20 text-[#F5A623]' : 'border-white/20 bg-white/5 text-white'
                            }`}
                        >
                            {l.full_name?.[0]?.toUpperCase() ?? 'U'}
                        </div>
                        <p className="mt-1 text-xs font-semibold text-white truncate max-w-20 text-center">{l.full_name}</p>
                        <p className="text-xs text-[#F5A623] font-bold">{l.total_points} pts</p>
                        <div
                            className={`mt-2 w-16 rounded-t-lg ${i === 0 ? 'h-16 bg-[#F5A623]/20' : i === 1 ? 'h-10 bg-white/5' : 'h-8 bg-white/5'}`}
                        />
                    </div>
                );
            })}
        </div>
    );
}

export default function LeaderboardIndex() {
    const [leaders, setLeaders]   = useState([]);
    const [currentRank, setCR]    = useState(null);
    const [loading, setLoading]   = useState(true);
    const [cityFilter, setCity]   = useState('');

    const fetchLeaders = (params = {}) => {
        setLoading(true);
        axios.get('/api/leaderboard', { params: { city: cityFilter, ...params } })
            .then((r) => {
                setLeaders(r.data.data?.leaders ?? []);
                setCR(r.data.data?.current_rank ?? null);
            })
            .catch(() => {})
            .finally(() => setLoading(false));
    };

    useEffect(() => { fetchLeaders(); }, []);

    return (
        <AppLayout title="Classement">
            <Head title="Classement BAC SVT — Dirassa AI" />

            <div className="mx-auto max-w-3xl space-y-6">
                <div>
                    <h2 className="text-xl font-bold text-white">Classement BAC SVT</h2>
                    <p className="text-sm text-[#6B6B7A]">
                        {currentRank ? `Ton classement : #${currentRank}` : 'Gagne des points en répondant aux exercices.'}
                    </p>
                </div>

                {/* City filter */}
                <form
                    onSubmit={(e) => { e.preventDefault(); fetchLeaders({ city: cityFilter }); }}
                    className="flex gap-3"
                >
                    <input
                        type="text"
                        value={cityFilter}
                        onChange={(e) => setCity(e.target.value)}
                        placeholder="Filtrer par ville..."
                        className="flex-1 rounded-xl border border-white/10 bg-[#16161F] px-4 py-2 text-sm text-white placeholder-[#6B6B7A] focus:border-[#F5A623] focus:outline-none"
                    />
                    <button
                        type="submit"
                        className="rounded-xl bg-[#F5A623] px-4 py-2 text-sm font-semibold text-[#0A0A0F] hover:bg-[#FFD166] transition-colors"
                    >
                        Filtrer
                    </button>
                    {cityFilter && (
                        <button
                            type="button"
                            onClick={() => { setCity(''); fetchLeaders({ city: '' }); }}
                            className="rounded-xl border border-white/10 px-4 py-2 text-sm text-[#6B6B7A] hover:text-white"
                        >
                            Tout
                        </button>
                    )}
                </form>

                {loading ? (
                    <div className="space-y-2">
                        {[...Array(5)].map((_, i) => (
                            <div key={i} className="h-14 animate-pulse rounded-xl bg-[#16161F]" />
                        ))}
                    </div>
                ) : leaders.length === 0 ? (
                    <div className="py-16 text-center text-[#6B6B7A]">
                        Aucun classement disponible. Commence à faire des exercices !
                    </div>
                ) : (
                    <>
                        {/* Podium */}
                        <div className="rounded-2xl border border-white/6 bg-[#16161F] overflow-hidden">
                            <Podium leaders={leaders} />
                        </div>

                        {/* Table */}
                        <div className="rounded-2xl border border-white/6 bg-[#16161F] overflow-hidden">
                            <div className="divide-y divide-white/5">
                                {leaders.map((leader) => (
                                    <div
                                        key={leader.student_id}
                                        className={`flex items-center gap-4 px-5 py-3 ${
                                            leader.is_current ? 'bg-[#F5A623]/5 border-l-2 border-[#F5A623]' : ''
                                        }`}
                                    >
                                        <span
                                            className={`w-8 text-center text-sm font-bold ${
                                                leader.rank <= 3 ? 'text-[#F5A623]' : 'text-[#6B6B7A]'
                                            }`}
                                        >
                                            {leader.rank <= 3 ? RANK_ICONS[leader.rank - 1] : `#${leader.rank}`}
                                        </span>
                                        <div className="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-sm font-bold text-white">
                                            {leader.full_name?.[0]?.toUpperCase() ?? 'U'}
                                        </div>
                                        <div className="flex-1 min-w-0">
                                            <p className={`text-sm font-medium truncate ${leader.is_current ? 'text-[#F5A623]' : 'text-white'}`}>
                                                {leader.full_name}
                                                {leader.is_current && ' (toi)'}
                                            </p>
                                            {leader.city && (
                                                <p className="text-xs text-[#6B6B7A]">{leader.city}</p>
                                            )}
                                        </div>
                                        <span className="font-bold text-[#F5A623]">{leader.total_points} pts</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
