import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import { AnimatePresence, motion } from 'framer-motion';
import { AlertTriangle, ArrowLeft, ArrowRight, CheckCircle2, ExternalLink, Flag, Maximize2, Send } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import Button from '@/Components/common/Button';
import Modal from '@/Components/common/Modal';
import Toast from '@/Components/common/Toast';
import useI18n from '@/Hooks/useI18n';

function formatTime(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remaining = seconds % 60;

    return `${hours}:${String(minutes).padStart(2, '0')}:${String(remaining).padStart(2, '0')}`;
}

export default function Session({ attempt, exam_url, time_limit_seconds = 10800, questions = [] }) {
    const { t } = useI18n();
    const initialAnswers = useMemo(() => Object.fromEntries((attempt.exam_answers ?? []).map((answer) => [
        answer.question_label,
        { text: answer.answer_text ?? '', flagged: Boolean(answer.flagged_for_review) },
    ])), [attempt.exam_answers]);

    const [answers, setAnswers] = useState(initialAnswers);
    const [currentIndex, setCurrentIndex] = useState(0);
    const [timeLeft, setTimeLeft] = useState(time_limit_seconds);
    const [toast, setToast] = useState(null);
    const [savedAt, setSavedAt] = useState(null);
    const [showSubmitModal, setShowSubmitModal] = useState(false);
    const [violations, setViolations] = useState(0);
    const [showViolationModal, setShowViolationModal] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const submitRef = useRef(false);
    const lastViolationAtRef = useRef(0);
    const timeLeftRef = useRef(time_limit_seconds);

    const currentQuestion = questions[currentIndex] ?? questions[0];
    const answeredCount = questions.filter((question) => (answers[question.label]?.text ?? '').trim().length > 0).length;
    const unansweredCount = Math.max(0, questions.length - answeredCount);

    const submitExam = useCallback((extra = {}) => {
        if (submitRef.current) return;
        submitRef.current = true;
        setIsSubmitting(true);
        router.post('/simulateur/submit', {
            attempt_id: attempt.id,
            violations_count: violations,
            ...extra,
        });
    }, [attempt.id, violations]);

    const recordViolation = useCallback(() => {
        const now = Date.now();
        if (submitRef.current || now - lastViolationAtRef.current < 1000) return;
        lastViolationAtRef.current = now;

        setViolations((current) => {
            const next = current + 1;
            if (next >= 2) {
                setToast({ type: 'error', title: t('violationDetected'), message: t('secondViolationAutoSubmit') });
                submitExam({ violations_count: next });
            } else {
                setShowViolationModal(true);
            }
            return next;
        });
    }, [submitExam, t]);

    useEffect(() => {
        const timer = window.setInterval(() => {
            setTimeLeft((current) => {
                if (current <= 1) {
                    setToast({ type: 'error', title: t('timeExpired'), message: t('examAutoSubmitted') });
                    submitExam();
                    return 0;
                }

                return current - 1;
            });
        }, 1000);

        return () => window.clearInterval(timer);
    }, [submitExam, t]);

    useEffect(() => {
        timeLeftRef.current = timeLeft;
    }, [timeLeft]);

    useEffect(() => {
        const handleVisibility = () => {
            if (document.hidden) recordViolation();
        };
        const blockClipboard = (event) => {
            if (event.target?.tagName === 'TEXTAREA') event.preventDefault();
        };

        document.addEventListener('visibilitychange', handleVisibility);
        document.addEventListener('copy', blockClipboard);
        document.addEventListener('paste', blockClipboard);

        return () => {
            document.removeEventListener('visibilitychange', handleVisibility);
            document.removeEventListener('copy', blockClipboard);
            document.removeEventListener('paste', blockClipboard);
        };
    }, [recordViolation]);

    useEffect(() => {
        setToast({ type: 'info', title: t('examMode'), message: t('fullscreenHint') });
    }, [t]);

    useEffect(() => {
        if (!currentQuestion) return undefined;

        const timeout = window.setTimeout(async () => {
            const value = answers[currentQuestion.label] ?? { text: '', flagged: false };
            await axios.post('/simulateur/answer', {
                attempt_id: attempt.id,
                question_label: currentQuestion.label,
                answer_text: value.text,
                part_number: currentQuestion.part_number,
                time_spent_seconds: Math.max(0, time_limit_seconds - timeLeftRef.current),
                max_points: currentQuestion.points,
                flagged_for_review: value.flagged,
            });
            setSavedAt(Date.now());
        }, 2000);

        return () => window.clearTimeout(timeout);
    }, [answers, attempt.id, currentQuestion, time_limit_seconds]);

    useEffect(() => {
        if (!savedAt) return undefined;

        const timeout = window.setTimeout(() => setSavedAt(null), 1800);

        return () => window.clearTimeout(timeout);
    }, [savedAt]);

    const updateCurrentAnswer = (value) => {
        setAnswers((current) => ({
            ...current,
            [currentQuestion.label]: {
                text: value,
                flagged: current[currentQuestion.label]?.flagged ?? false,
            },
        }));
    };

    const toggleFlag = () => {
        setAnswers((current) => ({
            ...current,
            [currentQuestion.label]: {
                text: current[currentQuestion.label]?.text ?? '',
                flagged: !current[currentQuestion.label]?.flagged,
            },
        }));
    };

    const requestFullscreen = async () => {
        await document.documentElement.requestFullscreen?.();
    };

    return (
        <div className="min-h-screen bg-[#0F0F1A] text-white">
            <Head title={`${t('examSession')} — Dirassa AI`} />
            {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

            <header className="fixed inset-x-0 top-0 z-40 border-b border-white/10 bg-[#0F0F1A]/95 px-4 py-3 backdrop-blur">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-sm font-black">D</div>
                        <div className="min-w-0">
                            <p className="text-sm font-black">Dirassa AI</p>
                            <p className="truncate text-xs text-white/60">{attempt.exam?.title}</p>
                        </div>
                    </div>

                    <div className={`rounded-2xl px-6 py-2 text-3xl font-black tracking-wider ${timeLeft < 600 ? 'bg-[#EF4444] text-white' : 'bg-white text-[#1E1B4B]'}`}>
                        ⏱ {formatTime(timeLeft)}
                    </div>

                    <div className="flex items-center gap-3">
                        <span className="rounded-full bg-white/10 px-4 py-2 text-sm font-black">{t('questionsAnswered', { answered: answeredCount, total: questions.length })}</span>
                        <Button onClick={() => setShowSubmitModal(true)} disabled={isSubmitting}>
                            <Send size={16} /> {t('submit')}
                        </Button>
                    </div>
                </div>
            </header>

            <main className="grid min-h-screen gap-0 pt-24 lg:grid-cols-[280px_1fr]">
                <aside className="border-r border-white/10 bg-white/[0.04] p-4">
                    <div className="sticky top-28">
                        <h2 className="text-lg font-black">{t('navigation')}</h2>
                        {[1, 2, 3].map((part) => (
                            <div key={part} className="mt-5">
                                <p className="mb-3 text-xs font-black uppercase tracking-[0.2em] text-white/45">{t('part')} {part}</p>
                                <div className="grid grid-cols-4 gap-2">
                                    {questions.filter((question) => question.part_number === part).map((question) => {
                                        const index = questions.findIndex((item) => item.label === question.label);
                                        const answer = answers[question.label];
                                        const answered = (answer?.text ?? '').trim().length > 0;
                                        const flagged = answer?.flagged;
                                        const isCurrent = index === currentIndex;

                                        return (
                                            <button
                                                key={question.label}
                                                type="button"
                                                onClick={() => setCurrentIndex(index)}
                                                className={`rounded-2xl p-[2px] ${isCurrent ? 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6]' : 'bg-transparent'}`}
                                            >
                                                <span className={`block rounded-[14px] px-3 py-2 text-sm font-black ${flagged ? 'bg-[#FACC15] text-[#1E1B4B]' : answered ? 'bg-[#5B6CF9] text-white' : 'bg-white text-[#1E1B4B]'}`}>
                                                    {index + 1}
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        ))}
                    </div>
                </aside>

                <section className="space-y-5 p-4 lg:p-6">
                    <div className="rounded-3xl border border-white/10 bg-white/[0.06] p-4">
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-lg font-black">{t('officialBacSubject')}</h2>
                            <div className="flex gap-2">
                                <button type="button" onClick={requestFullscreen} className="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2 text-sm font-black hover:bg-white/15">
                                    <Maximize2 size={16} /> {t('fullscreen')}
                                </button>
                                {exam_url && (
                                    <a href={exam_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-black text-[#1E1B4B]">
                                        <ExternalLink size={16} /> {t('openFullscreen')}
                                    </a>
                                )}
                            </div>
                        </div>
                        {exam_url ? (
                            <iframe src={exam_url} title={t('bacExamPdf')} className="h-[50vh] w-full rounded-2xl border border-white/10 bg-white" />
                        ) : (
                            <div className="grid h-[50vh] place-items-center rounded-2xl bg-white/5 text-white/60">{t('examPdfUnavailable')}</div>
                        )}
                    </div>

                    <motion.div key={currentQuestion?.label} initial={{ opacity: 0, y: 18 }} animate={{ opacity: 1, y: 0 }} className="rounded-3xl border border-white/10 bg-white p-5 text-[#1E1B4B]">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="text-xs font-black uppercase tracking-[0.2em] text-[#5B6CF9]">{t('part')} {currentQuestion?.part_number} — {t('question')} {currentQuestion?.label?.replace('Q', '')}</p>
                                <h2 className="mt-1 text-2xl font-black">{t('writtenAnswer')}</h2>
                            </div>
                            <span className="rounded-full bg-[#F8F7FF] px-4 py-2 text-sm font-black text-[#5B6CF9]">/ {currentQuestion?.points} pts</span>
                        </div>

                        <div className="relative mt-4">
                            <textarea
                                value={answers[currentQuestion?.label]?.text ?? ''}
                                onChange={(event) => updateCurrentAnswer(event.target.value)}
                                onPaste={(event) => event.preventDefault()}
                                onCopy={(event) => event.preventDefault()}
                                rows={7}
                                placeholder={t('writeAnswerHere')}
                                className="min-h-[12rem] w-full resize-y rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4 text-sm font-semibold leading-6 outline-none transition focus:border-[#5B6CF9] focus:bg-white"
                            />
                            <span className="absolute bottom-3 right-4 text-xs font-bold text-[#6B7280]">{t('charactersCount', { count: (answers[currentQuestion?.label]?.text ?? '').length })}</span>
                        </div>

                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <button type="button" onClick={toggleFlag} className={`inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-black ${answers[currentQuestion?.label]?.flagged ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#F8F7FF] text-[#6B7280]'}`}>
                                <Flag size={16} /> {t('flagForReview')}
                            </button>

                            <AnimatePresence>
                                {savedAt && (
                                    <motion.span initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0 }} className="inline-flex items-center gap-2 text-sm font-black text-[#047857]">
                                        <CheckCircle2 size={16} /> {t('saved')}
                                    </motion.span>
                                )}
                            </AnimatePresence>

                            <div className="flex gap-2">
                                <button type="button" onClick={() => setCurrentIndex((index) => Math.max(0, index - 1))} className="rounded-xl border border-[#E5E3FF] px-4 py-2 text-sm font-black text-[#1E1B4B]" disabled={currentIndex === 0}>
                                    <ArrowLeft size={16} />
                                </button>
                                <button type="button" onClick={() => setCurrentIndex((index) => Math.min(questions.length - 1, index + 1))} className="inline-flex items-center gap-2 rounded-xl bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] px-4 py-2 text-sm font-black text-white" disabled={currentIndex === questions.length - 1}>
                                    {t('next')} <ArrowRight size={16} />
                                </button>
                            </div>
                        </div>
                    </motion.div>
                </section>
            </main>

            <Modal
                open={showViolationModal}
                title={`${t('violationDetected')} (${violations}/2)`}
                onClose={() => setShowViolationModal(false)}
                footer={<Button onClick={() => setShowViolationModal(false)}>{t('continueExam')}</Button>}
            >
                <div className="flex gap-4">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#FEF3C7] text-[#B45309]"><AlertTriangle size={24} /></div>
                    <p className="text-sm leading-6 text-[#6B7280]">{t('violationBody')}</p>
                </div>
            </Modal>

            <Modal
                open={showSubmitModal}
                title={t('confirmSubmitExamTitle')}
                onClose={() => setShowSubmitModal(false)}
                footer={(
                    <div className="flex justify-end gap-3">
                        <button type="button" onClick={() => setShowSubmitModal(false)} className="rounded-xl px-4 py-2 text-sm font-black text-[#6B7280]">{t('cancel')}</button>
                        <Button onClick={() => submitExam()}>{t('submitExam')} →</Button>
                    </div>
                )}
            >
                <p className="text-sm font-bold text-[#1E1B4B]">{t('questionsAnswered', { answered: answeredCount, total: questions.length })} | {t('unansweredQuestions', { count: unansweredCount })}</p>
                <p className="mt-2 text-sm text-[#6B7280]">{t('submitExamBody')}</p>
            </Modal>
        </div>
    );
}
