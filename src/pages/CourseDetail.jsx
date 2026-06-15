import { useEffect, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { Link, useParams } from 'react-router-dom';
import Navbar from '../components/layout/Navbar.jsx';
import Badge from '../components/common/Badge.jsx';
import Card from '../components/common/Card.jsx';
import ExerciseDisplay from '../components/exercises/ExerciseDisplay.jsx';
import useAuth from '../hooks/useAuth.js';
import { coursesAPI, exercisesAPI } from '../services/api.js';
import { fadeUp } from '../utils/animations.js';

function videoId(link = '') {
    return link.match(/(?:youtu\.be\/|v=|embed\/)([a-zA-Z0-9_-]{6,})/)?.[1];
}

export default function CourseDetail() {
    const { id } = useParams();
    const { user, logout } = useAuth();
    const [course, setCourse] = useState(null);
    const [exercises, setExercises] = useState([]);

    useEffect(() => {
        coursesAPI.getById(id).then((r) => setCourse(r.data.data ?? r.data)).catch(() => setCourse({
            id, title: 'Math Bac: Fonctions', subject: 'Math', level: 'Terminale',
            youtube_link: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', duration_minutes: 45,
            description: 'Master core concepts with guided practice.', instructor_note: 'Focus on method and notation.',
        }));
        exercisesAPI.getByCourse(id).then((r) => setExercises(r.data.data ?? r.data)).catch(() => setExercises([]));
    }, [id]);

    const embed = videoId(course?.youtube_link);

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Courses" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <section className="course-detail-grid">
                    <div>
                        <div className="video-frame">{embed && <iframe src={`https://www.youtube.com/embed/${embed}`} title={course?.title} allowFullScreen />}</div>
                        <div className="course-detail-title"><Badge type="points">{course?.subject}</Badge><Badge>{course?.level}</Badge><h1>{course?.title}</h1></div>
                        <Card className="panel"><h2>Description</h2><p>{course?.description}</p><p>{course?.instructor_note}</p></Card>
                        <Card className="panel"><h2>Exercises completed {exercises.filter((e) => e.completed).length}/{exercises.length}</h2>{exercises.map((exercise) => <ExerciseDisplay key={exercise.id} exercise={exercise} onSubmit={(answer) => exercisesAPI.submit(exercise.id, answer).then((r) => r.data)} />)}</Card>
                    </div>
                    <aside className="course-sidebar">
                        <Card glow><h3>Course Info</h3><p>{course?.duration_minutes} minutes</p><Link to={`/exercises/${id}`}>Practice all exercises</Link></Card>
                        <Card><h3>Similar Courses</h3><Link to="/courses">Explore more courses</Link></Card>
                    </aside>
                </section>
            </main>
        </motion.div>
    );
}



