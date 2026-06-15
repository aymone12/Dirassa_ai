import { useEffect, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import Button from '../components/common/Button.jsx';
import Modal from '../components/common/Modal.jsx';
import StudyPlanCalendar from '../components/studyplan/StudyPlanCalendar.jsx';
import useAuth from '../hooks/useAuth.js';
import { studyPlanAPI } from '../services/api.js';
import { fadeUp } from '../utils/animations.js';

export default function StudyPlan() {
    const { user, logout } = useAuth();
    const [sessions, setSessions] = useState([]);
    const [isOpen, setIsOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [preferences, setPreferences] = useState({ hours_per_day: 2, weak_subjects: '' });
    const today = new Date().toISOString().slice(0, 10);

    useEffect(() => {
        studyPlanAPI.getByDate(today)
            .then((response) => setSessions(response.data.sessions ?? response.data.data ?? []))
            .catch(() => setSessions([]));
    }, [today]);

    const generate = async (event) => {
        event.preventDefault();
        setLoading(true);
        const response = await studyPlanAPI.generate(today, preferences);
        setSessions(response.data.sessions ?? response.data.data ?? []);
        setLoading(false);
        setIsOpen(false);
    };

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Study Plan" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header"><div><h1>Study Plan</h1><p>Your weekly plan by day and session.</p></div><Button onClick={() => setIsOpen(true)}>Generate Plan</Button></header>
                {loading ? <div className="skeleton-grid"><span /><span /><span /></div> : <StudyPlanCalendar sessions={sessions.length ? sessions : undefined} />}
                <Modal isOpen={isOpen} onClose={() => setIsOpen(false)} title="Generate study plan">
                    <form className="generate-form" onSubmit={generate}>
                        <label><span>Available hours per day</span><input type="number" min="1" value={preferences.hours_per_day} onChange={(e) => setPreferences({ ...preferences, hours_per_day: e.target.value })} /></label>
                        <label><span>Weak subjects</span><textarea value={preferences.weak_subjects} onChange={(e) => setPreferences({ ...preferences, weak_subjects: e.target.value })} placeholder="Math, SVT, PC..." /></label>
                        <Button type="submit" loading={loading}>Generate</Button>
                    </form>
                </Modal>
            </main>
        </motion.div>
    );
}



