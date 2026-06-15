import { useState } from 'react';
import { motion, AnimatePresence, useInView, useSpring, useTransform } from 'framer-motion';
import Badge from '../common/Badge.jsx';
import Button from '../common/Button.jsx';
import Card from '../common/Card.jsx';

export default function ExerciseDisplay({ exercise, onSubmit }) {
    const [answer, setAnswer] = useState('');
    const [status, setStatus] = useState(null);
    const [loading, setLoading] = useState(false);

    const submitAnswer = async () => {
        setLoading(true);
        const result = await onSubmit?.(answer, exercise);
        const isCorrect = result?.correct ?? answer === exercise.correct_answer;
        setStatus({
            correct: isCorrect,
            explanation: result?.explanation || exercise.explanation,
        });
        setLoading(false);
    };

    return (
        <Card className={`exercise-display ${status?.correct === false ? 'exercise-display--wrong' : ''}`}>
            {status?.correct && <span className="exercise-confetti" aria-hidden="true" />}
            <div className="exercise-display__top">
                <Badge difficulty={exercise.difficulty}>{exercise.difficulty}</Badge>
                <span>{exercise.subject}</span>
            </div>

            <h3>{exercise.question}</h3>

            {exercise.type === 'multiple_choice' ? (
                <div className="exercise-options">
                    {exercise.options?.map((option) => (
                        <button
                            className={answer === option ? 'selected' : ''}
                            type="button"
                            key={option}
                            onClick={() => setAnswer(option)}
                        >
                            {option}
                        </button>
                    ))}
                </div>
            ) : (
                <textarea
                    className="exercise-textarea"
                    value={answer}
                    placeholder="Write your answer..."
                    onChange={(event) => setAnswer(event.target.value)}
                />
            )}

            <Button loading={loading} disabled={!answer} onClick={submitAnswer}>
                Submit answer
            </Button>

            <AnimatePresence>
                {status && (
                    <motion.div
                        className={`exercise-feedback ${status.correct ? 'correct' : 'wrong'}`}
                        initial={{ opacity: 0, y: 12 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: 12 }}
                    >
                        <strong>{status.correct ? 'Correct!' : 'Not quite yet.'}</strong>
                        {status.explanation && <p>{status.explanation}</p>}
                    </motion.div>
                )}
            </AnimatePresence>
        </Card>
    );
}


