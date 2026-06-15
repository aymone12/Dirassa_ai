import { useEffect, useRef, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Navbar from '../components/layout/Navbar.jsx';
import CourseCard from '../components/courses/CourseCard.jsx';
import Button from '../components/common/Button.jsx';
import useAuth from '../hooks/useAuth.js';
import { coursesAPI } from '../services/api.js';
import { fadeUp, staggerContainer } from '../utils/animations.js';

const subjects = ['All', 'Math', 'SVT', 'PC', 'FranÃ§ais', 'Arabe', 'Anglais', 'Philo'];
const fallback = Array.from({ length: 6 }, (_, index) => ({
    id: index + 1,
    title: `Course ${index + 1}: Moroccan Curriculum`,
    subject: subjects[(index % 7) + 1],
    level: 'Terminale',
    youtube_link: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    duration_minutes: 35 + index * 5,
}));

export default function Courses() {
    const { user, logout } = useAuth();
    const [subject, setSubject] = useState('All');
    const [level, setLevel] = useState('');
    const [page, setPage] = useState(1);
    const [courses, setCourses] = useState([]);
    const [loading, setLoading] = useState(false);
    const gridRef = useRef(null);
    const isInView = useInView(gridRef, { once: true, margin: '-80px' });

    useEffect(() => {
        setLoading(true);
        coursesAPI.getAll(subject === 'All' ? undefined : subject, level || undefined, page)
            .then((response) => setCourses(response.data.data ?? response.data ?? []))
            .catch(() => setCourses(fallback))
            .finally(() => setLoading(false));
    }, [subject, level, page]);

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Courses" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header"><h1>Courses</h1><p>Find lessons by subject and level.</p></header>
                <div className="filter-bar">
                    {subjects.map((item) => <button className={subject === item ? 'active' : ''} key={item} onClick={() => { setSubject(item); setPage(1); }}>{item}</button>)}
                    <select value={level} onChange={(event) => setLevel(event.target.value)}>
                        <option value="">All levels</option><option>6Ã¨me</option><option>3Ã¨me</option><option>Terminale</option><option>Licence</option><option>Master</option>
                    </select>
                </div>
                {!loading && courses.length === 0 ? (
                    <div className="empty-state"><strong>âˆ…</strong><h2>No courses found for this filter</h2></div>
                ) : (
                    <motion.div ref={gridRef} className="course-grid" initial="initial" animate={isInView ? 'animate' : 'initial'} variants={staggerContainer}>
                        {(courses.length ? courses : fallback).slice(0, 10).map((course) => (
                            <motion.div key={course.id} variants={fadeUp}>
                                <CourseCard course={course} />
                            </motion.div>
                        ))}
                    </motion.div>
                )}
                <div className="pagination"><Button variant="ghost" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</Button><span>Page {page}</span><Button variant="ghost" onClick={() => setPage(page + 1)}>Next</Button></div>
            </main>
        </motion.div>
    );
}



