// resources/js/Pages/App/ExamSimulator.jsx - Timed BAC mock exam experience.

import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useMemo, useRef, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Toast from '@/Components/common/Toast';
import ExamPartNav from '@/Components/ExamSimulator/ExamPartNav';
import ExamProgressBar from '@/Components/ExamSimulator/ExamProgressBar';
import ExamQuestion from '@/Components/ExamSimulator/ExamQuestion';
import ExamTimer from '@/Components/ExamSimulator/ExamTimer';

export default function ExamSimulator() {
    const { mockExamId } = usePage().props;
    const [exam, setExam] = useState(null);
    const [attempt, setAttempt] = useState(null);
    const [answers, setAnswers] = useState({});
    const [questionTimes, setQuestionTimes] = useState({});
    const [activePartId, setActivePartId] = useState(null);
    const [activeQuestionId, setActiveQuestionId] = useState(null);
    const [timeLeft, setTimeLeft] = useState(10800);
    const [toast, setToast] = useState(null);
    const [submitting, setSubmitting] = useState(false);
    const saveTimers = useRef({});

    const questions = useMemo(() => exam?.parts?.flatMap((part) => part.questions) ?? [], [exam]);
    const answeredCount = questions.filter((question) => String(answers[question.id] ?? '').trim() !== '').length;
    const activePart = exam?.parts?.find((part) => part.id === activePartId) ?? exam?.parts?.[0];

    useEffect(() => {
        const load = async () => {
            try {
                const response = await axios.post(`/api/exam-simulator/${mockExamId}/start`);
                setExam(response.data.data.exam);
                setAttempt(response.data.data.attempt);
                setAnswers(Object.fromEntries(Object.entries(response.data.data.attempt.answers ?? {}).map(([key, value]) => [key, value.answer ?? ''])));
                setQuestionTimes(Object.fromEntries(Object.entries(response.data.data.attempt.answers ?? {}).map(([key, value]) => [key, value.time_spent_seconds ?? 0])));
                setActivePartId(response.data.data.exam.parts?.[0]?.id ?? null);
            } catch (error) {
                setToast({ type: 'error', title: 'Erreur', message: 'Impossible de démarrer le simulateur Bac.' });
            }
        };

        load();
    }, [mockExamId]);

    useEffect(() => {
        if (!attempt?.expires_at) return undefined;

        const tick = () => {
            const seconds = Math.max(0, Math.floor((new Date(attempt.expires_at).getTime() - Date.now()) / 1000));
            setTimeLeft(seconds);
            if (seconds === 0) submitExam(true);
        };

        tick();
        const interval = window.setInterval(tick, 1000);
        return () => window.clearInterval(interval);
    }, [attempt?.expires_at]);

    useEffect(() => {
        if (!activeQuestionId || submitting) return undefined;

        const interval = window.setInterval(() => {
            setQuestionTimes((current) => ({
                ...current,
                [activeQuestionId]: (current[activeQuestionId] ?? 0) + 1,
            }));
        }, 1000);

        return () => window.clearInterval(interval);
    }, [activeQuestionId, submitting]);

    const saveAnswer = (questionId, answer) => {
        if (!attempt) return;

        window.clearTimeout(saveTimers.current[questionId]);
        saveTimers.current[questionId] = window.setTimeout(async () => {
            try {
                await axios.post(`/api/exam-attempts/${attempt.id}/answers`, {
                    question_id: questionId,
                    answer,
                    time_spent_seconds: questionTimes[questionId] ?? 0,
                });
            } catch (error) {
                setToast({ type: 'error', title: 'Sauvegarde impossible', message: 'Ta réponse sera conservée localement puis renvoyée.' });
            }
        }, 700);
    };

    const updateAnswer = (questionId, answer) => {
        setAnswers((current) => ({ ...current, [questionId]: answer }));
        saveAnswer(questionId, answer);
    };

    const submitExam = async (automatic = false) => {
        if (!attempt || submitting) return;
        setSubmitting(true);

        try {
            await Promise.all(Object.entries(answers).map(([questionId, answer]) => axios.post(`/api/exam-attempts/${attempt.id}/answers`, {
                question_id: Number(questionId),
                answer,
                time_spent_seconds: questionTimes[questionId] ?? 0,
            })));
            const response = await axios.post(`/api/exam-attempts/${attempt.id}/submit`);
            router.visit(`/exam-simulator/${mockExamId}/results/${response.data.data.attempt.id}`);
        } catch (error) {
            setToast({
                type: 'error',
                title: automatic ? 'Temps écoulé' : 'Soumission impossible',
                message: 'Impossible de soumettre l’examen. Réessaie dans un instant.',
            });
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Simulateur BAC">
            <Head title="Simulateur BAC — Dirassa AI" />

            <div className="mx-auto max-w-6xl space-y-6">
                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                <div className="sticky top-0 z-10 rounded-2xl border border-[#E5E3FF] bg-white/95 p-4 shadow-dashboard-sm backdrop-blur">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p className="text-sm font-bold text-[#5B6CF9]">Épreuve blanche BAC</p>
                            <h1 className="text-xl font-black text-[#1E1B4B]">{exam?.title ?? 'Chargement...'}</h1>
                        </div>
                        <div className="flex items-center gap-3">
                            <ExamTimer timeLeft={timeLeft} />
                            <Button loading={submitting} onClick={() => submitExam(false)}>
                                Remettre la copie
                            </Button>
                        </div>
                    </div>
                </div>

                <ExamProgressBar answered={answeredCount} total={questions.length} />

                {exam && (
                    <>
                        <ExamPartNav parts={exam.parts} activePartId={activePart?.id} onSelect={setActivePartId} />

                        <section className="space-y-5">
                            <div className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-5">
                                <h2 className="text-lg font-black text-[#1E1B4B]">Partie {activePart.part_number}: {activePart.title}</h2>
                                <p className="mt-2 text-sm text-[#6B7280]">{activePart.instructions}</p>
                            </div>

                            {activePart.questions.map((question) => (
                                <ExamQuestion
                                    key={question.id}
                                    question={question}
                                    value={answers[question.id] ?? ''}
                                    onChange={updateAnswer}
                                    onFocus={setActiveQuestionId}
                                />
                            ))}
                        </section>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
