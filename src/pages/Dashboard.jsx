import { useEffect, useRef, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import Button from '../components/common/Button.jsx';
import Card from '../components/common/Card.jsx';
import Badge from '../components/common/Badge.jsx';
import useAuth from '../hooks/useAuth.js';
import useFetch from '../hooks/useFetch.js';
import { studyPlanAPI } from '../services/api.js';
import { fadeUp } from '../utils/animations.js';

function Counter({ value }) {
    const ref = useRef(null);
    const isInView = useInView(ref, { once: true, margin: '-80px' });
    const spring = useSpring(0, { stiffness: 100, damping: 30 });
    const [count, setCount] = useState(0);

    useEffect(() => {
        const unsubscribe = spring.on('change', (latest) => setCount(Math.round(latest)));
        return unsubscribe;
    }, [spring]);

    useEffect(() => {
        if (isInView) {
            spring.set(value || 0);
        }
    }, [isInView, spring, value]);

    return <span ref={ref}>{new Intl.NumberFormat().format(count)}</span>;
}

const fallbackCourses = [
    { id: 1, title: 'Math Bac: Fonctions', progress: 72 },
    { id: 2, title: 'SVT: GÃ©nÃ©tique', progress: 54 },
    { id: 3, title: 'PC: ElectricitÃ©', progress: 81 },
];

export default function Dashboard() {
    const { user, student, logout } = useAuth();
    const today = new Date().toISOString().slice(0, 10);
    const [plan, setPlan] = useState([]);
    const [generating, setGenerating] = useState(false);
    const { data: results } = useFetch('/api/student/results', {}, []);
    const { data: points } = useFetch('/api/student/points', {}, []);

    useEffect(() => {
        studyPlanAPI.getByDate(today)
            .then((response) => setPlan(response.data.sessions ?? response.data.data ?? []))
            .catch(() => setPlan([]));
    }, [today]);

    const generatePlan = async () => {
        setGenerating(true);
        const response = await studyPlanAPI.generate(today);
        setPlan(response.data.sessions ?? response.data.data ?? []);
        setGenerating(false);
    };

    const stats = [
        ['Total Points', points?.total ?? student?.points ?? 2450],
        ['Weekly Rank', points?.weekly_rank ?? 12],
        ['Study Streak', points?.streak ?? 7],
        ['Exercises Completed', results?.total ?? 84],
    ];
    const recentResults = results?.recent ?? results?.data ?? [];
    const date = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full' }).format(new Date());

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Dashboard" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header">
                    <div><h1>Bonjour, {user?.name ?? 'Student'}! ðŸ‘‹</h1><p>{date}</p></div>
                </header>
                <section className="dashboard-stats">
                    {stats.map(([label, value]) => <Card key={label}><span>{label}</span><strong><Counter value={value} /></strong></Card>)}
                </section>
                <section className="dashboard-grid">
                    <Card className="panel">
                        <h2>Continue Learning</h2>
                        {(student?.courses ?? fallbackCourses).slice(0, 3).map((course) => (
                            <div className="progress-item" key={course.id}>
                                <span>{course.title}</span><b>{course.progress}%</b><i><em style={{ width: `${course.progress}%` }} /></i>
                            </div>
                        ))}
                    </Card>
                    <Card className="panel" glow>
                        <h2>Today's Study Plan</h2>
                        {plan.length ? plan.map((item, index) => <p key={index}>{item.subject ?? item.title} â€” {item.duration ?? '45 min'}</p>) : (
                            <div className="empty-mini"><p>No plan for today yet.</p><Button loading={generating} onClick={generatePlan}>Generate Today's Plan</Button></div>
                        )}
                    </Card>
                </section>
                <Card className="panel">
                    <h2>Recent Results</h2>
                    <div className="results-table">
                        {(recentResults.length ? recentResults : [{ id: 1, title: 'Algebra quiz', passed: true }, { id: 2, title: 'SVT practice', passed: false }]).slice(0, 5).map((item) => (
                            <div key={item.id}><span>{item.title ?? item.exercise}</span><Badge difficulty={item.passed ? 'easy' : 'hard'}>{item.passed ? 'Pass' : 'Fail'}</Badge></div>
                        ))}
                    </div>
                </Card>
            </main>
        </motion.div>
    );
}



