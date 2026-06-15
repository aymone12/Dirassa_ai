import { useEffect, useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import { useParams } from 'react-router-dom';
import Navbar from '../components/layout/Navbar.jsx';
import ExerciseDisplay from '../components/exercises/ExerciseDisplay.jsx';
import useAuth from '../hooks/useAuth.js';
import { exercisesAPI } from '../services/api.js';
import { fadeUp } from '../utils/animations.js';

const fallback = [{
    id: 1,
    subject: 'Math',
    difficulty: 'medium',
    type: 'multiple_choice',
    question: 'What is the derivative of xÂ²?',
    options: ['x', '2x', 'xÂ²', '2'],
    correct_answer: '2x',
    explanation: 'Use the power rule: d(xÂ²)/dx = 2x.',
}];

export default function Exercises() {
    const { courseId } = useParams();
    const { user, logout } = useAuth();
    const [exercises, setExercises] = useState([]);

    useEffect(() => {
        exercisesAPI.getByCourse(courseId)
            .then((response) => setExercises(response.data.data ?? response.data))
            .catch(() => setExercises(fallback));
    }, [courseId]);

    return (
        <motion.div className="app-shell" variants={fadeUp} initial="initial" animate="animate" exit="exit">
            <Navbar active="Exercises" user={{ name: user?.name ?? 'Student' }} onLogout={logout} />
            <main className="dashboard-content">
                <header className="page-header"><h1>Exercises</h1><p>Practice, submit, and learn from feedback.</p></header>
                <div className="exercise-list">
                    {(exercises.length ? exercises : fallback).map((exercise) => (
                        <ExerciseDisplay key={exercise.id} exercise={exercise} onSubmit={(answer) => exercisesAPI.submit(exercise.id, answer).then((r) => r.data)} />
                    ))}
                </div>
            </main>
        </motion.div>
    );
}



