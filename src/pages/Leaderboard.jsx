import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import RankingTable from '../components/leaderboard/RankingTable.jsx';
import Card from '../components/common/Card.jsx';
import Button from '../components/common/Button.jsx';
import useAuth from '../hooks/useAuth.js';
import useLeaderboard from '../hooks/useLeaderboard.js';
import { fadeUp } from '../utils/animations.js';

export default function Leaderboard() {
    const { user, logout } = useAuth();
    const [city, setCity] = useState('');
    const [scope, setScope] = useState('weekly');
    const { rankings, currentUserRank, loading, loadMore, hasMore } = useLeaderboard(user?.id, { city, scope });
    const fallback = [
        { id: 1, name: 'Sara Ait', city: 'Rabat', points: 4200 },
        { id: 2, name: 'Yassine B', city: 'Casablanca', points: 3900 },
        { id: 3, name: 'Meryem C', city: 'Marrakech', points: 3500 },
    ];
    const rows = rankings.length ? rankings : fallback;

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Leaderboard" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header"><h1>Leaderboard</h1><p>Compete by week, city, or all-time points.</p></header>
                <div className="filter-bar">
                    <select value={city} onChange={(event) => setCity(event.target.value)}><option value="">All cities</option><option>Casablanca</option><option>Rabat</option><option>Marrakech</option><option>Fes</option></select>
                    <button className={scope === 'weekly' ? 'active' : ''} onClick={() => setScope('weekly')}>Weekly</button>
                    <button className={scope === 'all' ? 'active' : ''} onClick={() => setScope('all')}>All-time</button>
                </div>
                {currentUserRank && !rows.slice(0, 10).some((item) => item.id === user?.id) && <Card className="rank-pin" glow><span>Your rank</span><strong>#{currentUserRank.rank}</strong><p>{currentUserRank.points} points</p></Card>}
                <RankingTable users={rows} currentUserId={user?.id} />
                {hasMore && <div className="pagination"><Button loading={loading} onClick={loadMore}>Load more</Button></div>}
            </main>
        </motion.div>
    );
}



