import { Head, Link, usePage } from '@inertiajs/react';
import axios from 'axios';
import { motion } from 'framer-motion';
import { ArrowLeft, BookOpenCheck, CheckCircle2, Clock3, FileText, Loader2, PlayCircle, RotateCcw, Sparkles, Trophy } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import { LESSONS } from '@/data/lessons';
import useI18n from '@/Hooks/useI18n';

const STUDY_SECONDS = 30 * 60;
const BREAK_SECONDS = 5 * 60;

function formatSeconds(seconds) {
    const minutes = Math.floor(seconds / 60).toString().padStart(2, '0');
    const remaining = (seconds % 60).toString().padStart(2, '0');

    return `${minutes}:${remaining}`;
}

function findPlannerLesson(lessonId) {
    for (const [subject, lessons] of Object.entries(LESSONS)) {
        const lesson = lessons.find((item) => item.id === lessonId);

        if (lesson) {
            return { ...lesson, lessonId: lesson.id, subject };
        }
    }

    if (lessonId?.startsWith('math-')) {
        return { lessonId, id: lessonId, subject: 'Mathématiques', title: 'Session de mathématiques', chapter: lessonId.match(/(\d+)$/)?.[1] ?? 1 };
    }

    if (lessonId?.startsWith('pc-')) {
        return { lessonId, id: lessonId, subject: 'Physique-Chimie', title: 'Session de physique-chimie', chapter: lessonId.match(/(\d+)$/)?.[1] ?? 1 };
    }

    if (lessonId?.startsWith('svt-')) {
        return { lessonId, id: lessonId, subject: 'SVT', title: 'Session SVT', chapter: lessonId.match(/(\d+)$/)?.[1] ?? 1 };
    }

    return { lessonId, id: lessonId, subject: 'Bac', title: 'Session Bac', chapter: 1 };
}

function lessonSummary(lesson, t) {
    return [
        t('understandLessonGoal', { title: lesson.title }),
        t('identifyKeywordsGoal', { chapter: lesson.chapter, subject: lesson.subject }),
        t('practiceQuizGoal'),
    ];
}

function controlledEmbedUrl(url) {
    if (!url) return url;

    const separator = url.includes('?') ? '&' : '?';

    return url.includes('enablejsapi=1') ? url : `${url}${separator}enablejsapi=1`;
}

export default function PlannerLessonShow({ lessonId }) {
    const { auth } = usePage().props;
    const { t } = useI18n();
    const lesson = useMemo(() => findPlannerLesson(lessonId), [lessonId]);
    const [video, setVideo] = useState(null);
    const [videoError, setVideoError] = useState(null);
    const [loadingVideo, setLoadingVideo] = useState(true);
    const [refreshToken, setRefreshToken] = useState(0);
    const [progress, setProgress] = useState(null);
    const [phase, setPhase] = useState('study');
    const [secondsLeft, setSecondsLeft] = useState(STUDY_SECONDS);
    const [timerRunning, setTimerRunning] = useState(false);
    const [totalMinutes, setTotalMinutes] = useState(0);
    const [quizQuestions, setQuizQuestions] = useState([]);
    const [quizAnswers, setQuizAnswers] = useState({});
    const [quizLoading, setQuizLoading] = useState(false);
    const [scoreResult, setScoreResult] = useState(null);
    const [lessonExercises, setLessonExercises] = useState(null);
    const [exerciseSelections, setExerciseSelections] = useState({});
    const [exerciseResults, setExerciseResults] = useState({});
    const [studyGateMessage, setStudyGateMessage] = useState(null);
    const [breakMessage, setBreakMessage] = useState(null);
    const [breakUsed, setBreakUsed] = useState(false);
    const [videoProgress, setVideoProgress] = useState(null);
    const intervalRef = useRef(null);
    const trackingIntervalRef = useRef(null);
    const videoRef = useRef(null);
    const iframeRef = useRef(null);
    const playerRef = useRef(null);
    const suppressPauseBreakRef = useRef(false);
    const startReportedRef = useRef(false);
    const lastTrackedAtRef = useRef(null);
    const watchedSecondsRef = useRef(0);
    const durationSecondsRef = useRef(STUDY_SECONDS);
    const maxPositionSecondsRef = useRef(0);
    const tabSwitchCountRef = useRef(0);
    const inactiveSecondsRef = useRef(0);
    const skipAttemptsRef = useRef(0);
    const studySecondsRemainingRef = useRef(STUDY_SECONDS);
    const phaseRef = useRef('study');
    const secondsLeftRef = useRef(STUDY_SECONDS);
    const breakUsedRef = useRef(false);
    const demoMode = ['student1@dirassa.ma', 'student2@dirassa.ma'].includes(auth?.user?.email);

    const sendVideoCommand = useCallback((command, args = []) => {
        iframeRef.current?.contentWindow?.postMessage(JSON.stringify({
            event: 'command',
            func: command,
            args,
        }), '*');
    }, []);

    const playReminderSound = useCallback(() => {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            const context = new AudioContext();
            const oscillator = context.createOscillator();
            const gain = context.createGain();

            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(880, context.currentTime);
            gain.gain.setValueAtTime(0.001, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.25, context.currentTime + 0.04);
            gain.gain.exponentialRampToValueAtTime(0.001, context.currentTime + 1.2);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start();
            oscillator.stop(context.currentTime + 1.25);
        } catch {
            // Browsers can block audio; the visual reminder still appears.
        }
    }, []);

    useEffect(() => {
        phaseRef.current = phase;
        secondsLeftRef.current = secondsLeft;
        breakUsedRef.current = breakUsed;
    }, [breakUsed, phase, secondsLeft]);

    useEffect(() => {
        let hiddenAt = null;

        const handleVisibilityChange = () => {
            if (document.hidden) {
                tabSwitchCountRef.current += 1;
                hiddenAt = Date.now();
                return;
            }

            if (hiddenAt) {
                inactiveSecondsRef.current += Math.round((Date.now() - hiddenAt) / 1000);
                hiddenAt = null;
            }
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => document.removeEventListener('visibilitychange', handleVisibilityChange);
    }, []);

    const startBreak = useCallback(() => {
        if (breakUsedRef.current) {
            setBreakMessage(t('breakAlreadyUsed'));
            suppressPauseBreakRef.current = true;
            window.setTimeout(() => sendVideoCommand('playVideo'), 700);
            return;
        }

        studySecondsRemainingRef.current = phaseRef.current === 'study'
            ? secondsLeftRef.current
            : studySecondsRemainingRef.current;
        breakUsedRef.current = true;
        setBreakUsed(true);
        setPhase('break');
        setSecondsLeft(BREAK_SECONDS);
        setTimerRunning(true);
        setBreakMessage(t('breakStarted'));
    }, [sendVideoCommand, t]);

    const saveProgress = useCallback((status, minutes, selectedVideo = videoRef.current) => {
        if (!lesson) return;

        setProgress((current) => ({
            ...(current ?? {}),
            status,
            minutes_studied: minutes,
            video_id: selectedVideo?.id ?? null,
        }));

        axios.post('/api/planner/progress', {
            lesson_id: lesson.lessonId,
            video_id: selectedVideo?.id ?? null,
            video_position_sec: 0,
            status,
            minutes_studied: minutes,
        }).catch(() => {});
    }, [lesson]);

    useEffect(() => {
        if (!lesson) return;

        axios.get('/api/planner/progress', { silent: true })
            .then((response) => {
                const current = response.data.data?.[lesson.lessonId] ?? null;
                setProgress(current);
                setVideoProgress(current);
                setTotalMinutes(Number(current?.minutes_studied ?? 0));
                watchedSecondsRef.current = Number(current?.watched_seconds ?? 0);
                durationSecondsRef.current = Number(current?.duration_seconds ?? STUDY_SECONDS) || STUDY_SECONDS;
                maxPositionSecondsRef.current = Number(current?.max_position_seconds ?? 0);
            })
            .catch(() => {});
    }, [lesson]);

    useEffect(() => {
        if (!lesson) return;

        setLoadingVideo(true);
        setVideo(null);
        setVideoError(null);

        axios.get('/api/planner/youtube-search', {
            params: {
                lesson_id: lesson.lessonId,
                title: lesson.title,
                subject: lesson.subject,
                refresh: refreshToken > 0,
            },
        }).then((response) => {
            const selectedVideo = response.data.data;
            videoRef.current = selectedVideo;
            setVideo(selectedVideo);
            startReportedRef.current = false;
            watchedSecondsRef.current = Number(progress?.watched_seconds ?? 0);
            durationSecondsRef.current = Number(progress?.duration_seconds ?? (selectedVideo?.duration_min ? selectedVideo.duration_min * 60 : STUDY_SECONDS)) || STUDY_SECONDS;
        }).catch((error) => {
            setVideoError(error.response?.data?.message ?? t('videoUnavailable'));
        }).finally(() => setLoadingVideo(false));
    }, [lesson, progress?.duration_seconds, progress?.watched_seconds, refreshToken, t]);

    const postVideoStart = useCallback(async () => {
        if (!lesson || !videoRef.current || startReportedRef.current) return;

        startReportedRef.current = true;
        const duration = Math.max(1, Math.round(playerRef.current?.getDuration?.() || durationSecondsRef.current || STUDY_SECONDS));
        durationSecondsRef.current = duration;

        const response = await axios.post('/api/planner/video/start', {
            lesson_id: lesson.lessonId,
            video_id: videoRef.current?.id ?? null,
            duration_seconds: duration,
        });
        setVideoProgress(response.data.data);
        setProgress((current) => ({ ...(current ?? {}), ...(response.data.data ?? {}) }));
    }, [lesson]);

    const postVideoProgress = useCallback(async () => {
        if (!lesson || !videoRef.current || !playerRef.current) return;

        const now = Date.now();
        const position = Math.max(0, Math.round(playerRef.current.getCurrentTime?.() || 0));
        const duration = Math.max(1, Math.round(playerRef.current.getDuration?.() || durationSecondsRef.current || STUDY_SECONDS));
        const previousPosition = Number(maxPositionSecondsRef.current ?? 0);

        if (previousPosition > 0 && position > previousPosition + 30) {
            skipAttemptsRef.current += 1;
            sendVideoCommand('seekTo', [previousPosition, true]);
        }

        if (lastTrackedAtRef.current) {
            watchedSecondsRef.current = Math.min(duration, watchedSecondsRef.current + Math.max(0, Math.round((now - lastTrackedAtRef.current) / 1000)));
        }

        lastTrackedAtRef.current = now;
        durationSecondsRef.current = duration;

        const response = await axios.post('/api/planner/video/progress', {
            lesson_id: lesson.lessonId,
            video_id: videoRef.current?.id ?? null,
            duration_seconds: duration,
            position_seconds: position,
            watched_seconds: Math.round(watchedSecondsRef.current),
            inactive_seconds: inactiveSecondsRef.current,
            tab_switch_count: tabSwitchCountRef.current,
            skip_attempts: skipAttemptsRef.current,
        });

        setVideoProgress(response.data.data);
        setProgress((current) => ({ ...(current ?? {}), ...(response.data.data ?? {}) }));
        maxPositionSecondsRef.current = Number(response.data.data?.max_position_seconds ?? maxPositionSecondsRef.current);
        setTotalMinutes(Math.floor((response.data.data?.watched_seconds ?? watchedSecondsRef.current) / 60));
    }, [lesson, sendVideoCommand]);

    const finishVideo = useCallback(async () => {
        if (!lesson || !videoRef.current) return;

        window.clearInterval(trackingIntervalRef.current);
        await postVideoProgress();

        const duration = Math.max(1, Math.round(playerRef.current?.getDuration?.() || durationSecondsRef.current || STUDY_SECONDS));
        const response = await axios.post('/api/planner/video/finish', {
            lesson_id: lesson.lessonId,
            video_id: videoRef.current?.id ?? null,
            duration_seconds: duration,
            position_seconds: Math.round(playerRef.current?.getCurrentTime?.() || duration),
            watched_seconds: Math.round(watchedSecondsRef.current),
        });

        setVideoProgress(response.data.data);
        setProgress((current) => ({ ...(current ?? {}), ...(response.data.data ?? {}) }));
        setLessonExercises(response.data.data?.next_exercises ?? null);
        maxPositionSecondsRef.current = Number(response.data.data?.max_position_seconds ?? maxPositionSecondsRef.current);
        setStudyGateMessage(null);
        setBreakMessage(t('sessionCompletedQuizUnlocked'));
        sendVideoCommand('stopVideo');
    }, [lesson, postVideoProgress, sendVideoCommand, t]);

    const tick = useCallback(() => {
        setSecondsLeft((current) => {
            if (current > 1) {
                return current - 1;
            }

            window.clearInterval(intervalRef.current);
            setTimerRunning(false);

            if (phase === 'study') {
                suppressPauseBreakRef.current = true;
                sendVideoCommand('stopVideo');
                setTotalMinutes((minutes) => {
                    const next = minutes + 30;
                    setStudyGateMessage(null);
                    saveProgress('in_progress', next);
                    return next;
                });
                setPhase('study');
                setSecondsLeft(STUDY_SECONDS);
                setBreakMessage(t('sessionCompletedQuizUnlocked'));
            } else {
                playReminderSound();
                setPhase('study');
                setSecondsLeft(studySecondsRemainingRef.current);
                setTimerRunning(true);
                suppressPauseBreakRef.current = true;
                sendVideoCommand('playVideo');
                setBreakMessage(t('breakFinished'));
            }

            return 0;
        });
    }, [phase, playReminderSound, saveProgress, sendVideoCommand, t]);

    useEffect(() => {
        if (!video?.embed_url || !iframeRef.current) return undefined;

        const initPlayer = () => {
            if (!window.YT?.Player || !iframeRef.current) return;

            playerRef.current?.destroy?.();
            playerRef.current = new window.YT.Player(iframeRef.current, {
                events: {
                    onStateChange: (event) => {
                        if (event.data === window.YT.PlayerState.PLAYING) {
                            suppressPauseBreakRef.current = false;
                            setBreakMessage(null);
                            setStudyGateMessage(null);
                            setPhase('study');
                            setTimerRunning(true);
                            postVideoStart().catch(() => {});
                            lastTrackedAtRef.current = Date.now();
                            window.clearInterval(trackingIntervalRef.current);
                            trackingIntervalRef.current = window.setInterval(() => {
                                postVideoProgress().catch(() => {});
                            }, 10000);
                        }

                        if (event.data === window.YT.PlayerState.PAUSED) {
                            window.clearInterval(trackingIntervalRef.current);
                            postVideoProgress().catch(() => {});
                            if (suppressPauseBreakRef.current) {
                                suppressPauseBreakRef.current = false;
                                return;
                            }

                            startBreak();
                        }

                        if (event.data === window.YT.PlayerState.ENDED) {
                            setTimerRunning(false);
                            finishVideo().catch((error) => {
                                setStudyGateMessage(error.response?.data?.message ?? t('watchFocusSessionToUnlockQuiz'));
                            });
                        }
                    },
                },
            });
        };

        if (window.YT?.Player) {
            initPlayer();
        } else {
            const existingScript = document.querySelector('script[src="https://www.youtube.com/iframe_api"]');
            if (!existingScript) {
                const script = document.createElement('script');
                script.src = 'https://www.youtube.com/iframe_api';
                document.body.appendChild(script);
            }

            const previousReady = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = () => {
                previousReady?.();
                initPlayer();
            };
        }

        return () => {
            window.clearInterval(trackingIntervalRef.current);
            playerRef.current?.destroy?.();
            playerRef.current = null;
        };
    }, [finishVideo, postVideoProgress, postVideoStart, startBreak, t, video?.embed_url]);

    useEffect(() => {
        if (timerRunning) {
            intervalRef.current = window.setInterval(tick, 1000);
        }

        return () => window.clearInterval(intervalRef.current);
    }, [timerRunning, tick]);

    const startTimer = () => {
        setStudyGateMessage(null);
        setBreakMessage(null);
        sendVideoCommand('playVideo');
        setTimerRunning(true);
        saveProgress('in_progress', totalMinutes);
    };

    const pauseTimer = () => {
        setTimerRunning(false);
        suppressPauseBreakRef.current = true;
        sendVideoCommand('pauseVideo');
        startBreak();
        saveProgress('in_progress', totalMinutes);
    };

    const loadQuiz = async () => {
        if (!lesson) return;

        if (!demoMode && !videoProgress?.quiz_unlocked && progress?.status !== 'completed') {
            setStudyGateMessage(t('watchFocusSessionToUnlockQuiz'));
            return;
        }

        setStudyGateMessage(null);
        setQuizLoading(true);

        try {
            const response = await axios.get('/api/planner/quiz/questions', {
                params: {
                    lesson_id: lesson.lessonId,
                    title: lessonDisplayTitle,
                    subject: lesson.subject,
                },
            });
            setQuizQuestions(response.data.data?.questions ?? []);
            setScoreResult(null);
        } catch (error) {
            setStudyGateMessage(error.response?.data?.message ?? t('watchFocusSessionToUnlockQuiz'));
        } finally {
            setQuizLoading(false);
        }
    };

    const loadLessonExercises = async () => {
        if (!lesson) return;

        try {
            const response = await axios.get(`/api/planner/lessons/${lesson.lessonId}/exercises`, { silent: true });
            setLessonExercises(response.data.data ?? null);
            setStudyGateMessage(null);
        } catch (error) {
            setStudyGateMessage(error.response?.data?.message ?? t('watchFocusSessionToUnlockQuiz'));
        }
    };

    useEffect(() => {
        if (demoMode || videoProgress?.video_completed || videoProgress?.quiz_unlocked || progress?.status === 'completed') {
            loadLessonExercises();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [demoMode, videoProgress?.video_completed, videoProgress?.quiz_unlocked, progress?.status]);

    const selectExerciseAnswer = (exercise, option) => {
        const correct = option === exercise.correct_answer;
        setExerciseSelections((current) => ({ ...current, [exercise.id]: option }));
        setExerciseResults((current) => ({
            ...current,
            [exercise.id]: {
                correct,
                selected: option,
                correctAnswer: exercise.correct_answer,
            },
        }));
    };

    const submitQuiz = async () => {
        if (!lesson) return;

        setQuizLoading(true);

        try {
            const response = await axios.post('/api/planner/quiz/submit', {
                lesson_id: lesson.lessonId,
                title: lessonDisplayTitle,
                subject: lesson.subject,
                answers: quizQuestions.map((question) => ({
                    question_id: question.id,
                    selected_answer: quizAnswers[question.id] ?? null,
                })),
            });
            const result = response.data.data;
            setScoreResult(result);
            setProgress((current) => ({
                ...(current ?? {}),
                status: result.lesson_status,
                minutes_studied: totalMinutes,
            }));
        } finally {
            setQuizLoading(false);
        }
    };

    const lessonDisplayTitle = video?.title || lesson.title;
    const progressPercent = videoProgress?.completion_percent ?? (phase === 'study'
        ? ((STUDY_SECONDS - secondsLeft) / STUDY_SECONDS) * 100
        : ((BREAK_SECONDS - secondsLeft) / BREAK_SECONDS) * 100);
    const quizLocked = !demoMode && !videoProgress?.quiz_unlocked && progress?.status !== 'completed';

    if (!lesson) {
        return (
            <AppLayout title={t('plannerLessonMissing')}>
                <Head title={`${t('plannerLessonMissing')} - Dirassa AI`} />
                <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-10 text-center shadow-dashboard-sm">
                    <h1 className="text-2xl font-black text-[#10131A]">{t('plannerLessonMissing')}</h1>
                    <p className="mt-2 text-sm font-semibold text-[#6B7280]">{t('plannerLessonMissingBody')}</p>
                    <Link href="/planner" className="mt-5 inline-flex rounded-2xl bg-[#2D8FFF] px-5 py-3 text-sm font-black text-white">
                        {t('planner')}
                    </Link>
                </div>
            </AppLayout>
        );
    }

    return (
        <AppLayout title={lessonDisplayTitle}>
            <Head title={`${lessonDisplayTitle} - Dirassa AI`} />

            <div className="mx-auto max-w-7xl space-y-6">
                <Link href="/planner" className="inline-flex items-center gap-2 text-sm font-black text-[#2D8FFF] transition hover:brightness-110">
                    <ArrowLeft size={16} />
                    {t('planner')}
                </Link>

                <section className="overflow-hidden rounded-[2rem] border border-[#E5EDF7] bg-white p-6 shadow-dashboard-md">
                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(320px,0.75fr)]">
                        <div>
                            {demoMode && (
                                <div className="mb-3 inline-flex rounded-full border border-[#FACC15] bg-[#FEF9C3] px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-[#A16207]">
                                    Demo account
                                </div>
                            )}
                            <div className="mb-4 inline-flex items-center gap-2 rounded-full border border-[#B8DCFF] bg-[#EAF4FF] px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">
                                <PlayCircle size={15} /> {t('generatedThumbnailBadge')} SVT
                            </div>
                            <h1 className="max-w-3xl text-3xl font-black tracking-tight text-[#10131A] md:text-4xl">{lessonDisplayTitle}</h1>
                            <p className="mt-3 text-sm font-semibold text-[#6B7280]">
                                {t('lessonMetaLine', { subject: lesson.subject, chapter: lesson.chapter })}
                            </p>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
                            {[
                                [t('status'), progress?.status === 'completed' ? t('completed') : progress?.status === 'quiz_failed' ? t('quizRetryNeeded') : progress?.status === 'in_progress' ? t('inProgress') : t('notStarted')],
                                [t('studyTime'), `${totalMinutes} min`],
                                [t('reward'), '+20 XP'],
                            ].map(([label, value]) => (
                                <div key={label} className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                    <p className="text-xs font-bold uppercase tracking-wider text-[#6B7280]">{label}</p>
                                    <p className="mt-1 text-xl font-black text-[#10131A]">{value}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(320px,0.75fr)]">
                    <div className="space-y-6">
                        <div className="overflow-hidden rounded-[2rem] border border-[#E5EDF7] bg-white shadow-dashboard-sm">
                            <div className="border-b border-[#E5EDF7] px-5 py-4">
                                <p className="text-sm font-black text-[#10131A]">{t('courseVideo')}</p>
                                <p className="mt-1 text-xs font-semibold text-[#6B7280]">{t('courseVideoHelp')}</p>
                            </div>

                            {loadingVideo && (
                                <div className="flex aspect-video items-center justify-center bg-[#F7FAFF] text-sm font-bold text-[#6B7280]">
                                    <Loader2 className="mr-2 animate-spin text-[#2D8FFF]" size={18} />
                                    {t('preparingCourse')}
                                </div>
                            )}

                            {videoError && !loadingVideo && (
                                <div className="flex aspect-video flex-col items-center justify-center gap-3 bg-[#F7FAFF] px-6 text-center">
                                    <p className="text-lg font-black text-[#10131A]">{t('videoUnavailable')}</p>
                                    <p className="max-w-md text-sm font-semibold text-[#6B7280]">{videoError}</p>
                                    <button type="button" onClick={loadQuiz} className="inline-flex items-center gap-2 rounded-2xl bg-[#2D8FFF] px-5 py-3 text-sm font-black text-white">
                                        <BookOpenCheck size={16} />
                                        {t('startPractice')}
                                    </button>
                                </div>
                            )}

                            {video?.mismatch_detected && !loadingVideo && (
                                <div className="flex aspect-video flex-col items-center justify-center gap-3 bg-[#FEF3C7] px-6 text-center">
                                    <p className="text-lg font-black text-[#92400E]">Content mismatch detected.</p>
                                    <p className="max-w-md text-sm font-semibold text-[#92400E]">
                                        This video does not match the subject, chapter, lesson title, or BAC level, so it is blocked.
                                    </p>
                                    <button type="button" onClick={() => setRefreshToken((value) => value + 1)} className="inline-flex items-center gap-2 rounded-2xl bg-[#10131A] px-5 py-3 text-sm font-black text-white">
                                        <RotateCcw size={16} />
                                        {t('retry')}
                                    </button>
                                </div>
                            )}

                            {video && !loadingVideo && !video.embed_url && !video.mismatch_detected && (
                                <div className="flex aspect-video flex-col items-center justify-center gap-3 bg-[#F7FAFF] px-6 text-center">
                                    <p className="text-lg font-black text-[#10131A]">{t('continueWithoutVideo')}</p>
                                    <p className="max-w-md text-sm font-semibold text-[#6B7280]">
                                        {t('noAdaptedVideoBody')}
                                    </p>
                                    <button type="button" onClick={() => setRefreshToken((value) => value + 1)} className="inline-flex items-center gap-2 rounded-2xl bg-[#2D8FFF] px-5 py-3 text-sm font-black text-white">
                                        <RotateCcw size={16} />
                                        {t('retry')}
                                    </button>
                                </div>
                            )}

                            {video && !loadingVideo && video.embed_url && (
                                <>
                                    <div className="aspect-video bg-black">
                                        <iframe
                                            ref={iframeRef}
                                            src={controlledEmbedUrl(video.embed_url)}
                                            className="h-full w-full"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                            allowFullScreen
                                            title={video.title}
                                        />
                                    </div>
                                    <div className="grid gap-3 p-5 text-sm font-semibold text-[#6B7280] sm:grid-cols-2">
                                        <span>{t('teacherChannel')}: {video.channel}</span>
                                        <span>{t('duration')}: {video.duration_min} min</span>
                                    </div>
                                </>
                            )}
                        </div>

                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{t('lessonSummary')}</p>
                                    <h2 className="mt-2 text-2xl font-black text-[#10131A]">{t('beforePractice')}</h2>
                                </div>
                                <FileText className="text-[#2D8FFF]" size={24} />
                            </div>
                            <div className="mt-4 grid gap-3 md:grid-cols-3">
                                {lessonSummary(lesson, t).map((item) => (
                                    <div key={item} className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                        <p className="text-sm font-semibold leading-6 text-[#10131A]">{item}</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {lessonExercises && (
                            <div className="rounded-[2rem] border border-[#B8DCFF] bg-[#EAF4FF] p-5 shadow-dashboard-sm">
                                <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{t('lessonExercisesTitle')}</p>
                                <h2 className="mt-2 text-2xl font-black text-[#10131A]">{lessonDisplayTitle}</h2>
                                {lessonExercises.items?.length > 0 ? (
                                    <div className="mt-4 space-y-3">
                                        {lessonExercises.items.slice(0, 3).map((exercise, index) => (
                                            <div key={exercise.id} className="rounded-2xl border border-[#B8DCFF] bg-white p-4">
                                                <p className="text-sm font-black text-[#10131A]">{index + 1}. {exercise.question}</p>
                                                <p className="mt-2 text-xs font-bold text-[#6B7280]">
                                                    {t(`difficulty_${exercise.difficulty_key ?? 'medium'}`)} - {exercise.points} XP
                                                </p>
                                                <div className="mt-4 grid gap-2 sm:grid-cols-2">
                                                    {(exercise.options ?? []).map((option) => {
                                                        const result = exerciseResults[exercise.id];
                                                        const isSelected = exerciseSelections[exercise.id] === option;
                                                        const isCorrectOption = result && option === exercise.correct_answer;
                                                        const isWrongSelection = result && isSelected && !result.correct;

                                                        return (
                                                            <button
                                                                key={option}
                                                                type="button"
                                                                onClick={() => selectExerciseAnswer(exercise, option)}
                                                                className={`rounded-2xl border px-4 py-3 text-left text-sm font-black transition ${
                                                                    isCorrectOption
                                                                        ? 'border-[#22C55E] bg-[#DCFCE7] text-[#166534]'
                                                                        : isWrongSelection
                                                                            ? 'border-[#EF4444] bg-[#FEE2E2] text-[#991B1B]'
                                                                            : isSelected
                                                                                ? 'border-[#2D8FFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                                                : 'border-[#E5EDF7] bg-[#F7FAFF] text-[#10131A] hover:border-[#B8DCFF]'
                                                                }`}
                                                            >
                                                                {option}
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                                {exerciseResults[exercise.id] && (
                                                    <div className={`mt-4 rounded-2xl p-4 text-sm font-semibold ${
                                                        exerciseResults[exercise.id].correct
                                                            ? 'bg-[#DCFCE7] text-[#166534]'
                                                            : 'bg-[#FEF3C7] text-[#92400E]'
                                                    }`}>
                                                        <p className="font-black">
                                                            {exerciseResults[exercise.id].correct ? t('correctAnswer') : t('answerNeedsReview')}
                                                        </p>
                                                        {!exerciseResults[exercise.id].correct && (
                                                            <p className="mt-1">{t('correctAnswer')}: {exerciseResults[exercise.id].correctAnswer}</p>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="mt-3 text-sm font-semibold leading-6 text-[#6B7280]">
                                        {t('noTeacherExerciseReady', { language: lessonExercises.ai_generation?.language === 'fr' ? t('frenchLanguage') : t('arabicLanguage') })}
                                    </p>
                                )}
                            </div>
                        )}

                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{t('validationQuiz')}</p>
                                    <h2 className="mt-2 text-2xl font-black text-[#10131A]">{t('validateUnderstanding')}</h2>
                                </div>
                                <button type="button" onClick={loadQuiz} disabled={quizLoading || quizLocked} className="inline-flex items-center gap-2 rounded-2xl bg-[#2D8FFF] px-5 py-3 text-sm font-black text-white disabled:opacity-60">
                                    {quizLoading ? <Loader2 size={16} className="animate-spin" /> : <BookOpenCheck size={16} />}
                                    {quizLocked ? t('quizLocked') : t('generateQuiz')}
                                </button>
                            </div>

                            {(quizLocked || studyGateMessage) && (
                                <div className="mt-4 rounded-2xl border border-[#B8DCFF] bg-[#EAF4FF] px-4 py-3 text-sm font-black text-[#2D8FFF]">
                                    {studyGateMessage ?? t('finishFocusToUnlockQuiz')}
                                </div>
                            )}

                            {quizQuestions.length > 0 && (
                                <div className="mt-5 space-y-4">
                                    {quizQuestions.map((question, index) => {
                                        const gradedAnswer = scoreResult?.answers?.find((answer) => answer.question_id === question.id);

                                        return (
                                            <div key={question.id} className="rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-4">
                                                <p className="text-sm font-black text-[#10131A]">{index + 1}. {question.question_text}</p>
                                                <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                                    {question.options.map((option) => {
                                                        const isSelected = quizAnswers[question.id] === option;
                                                        const isCorrectOption = gradedAnswer && option === gradedAnswer.correct_answer;
                                                        const isWrongSelection = gradedAnswer && isSelected && !gradedAnswer.correct;

                                                        return (
                                                            <button
                                                                key={option}
                                                                type="button"
                                                                onClick={() => setQuizAnswers((current) => ({ ...current, [question.id]: option }))}
                                                                disabled={Boolean(scoreResult)}
                                                                className={`rounded-xl border px-3 py-2 text-left text-sm font-bold transition ${
                                                                    isCorrectOption
                                                                        ? 'border-[#22C55E] bg-[#DCFCE7] text-[#166534]'
                                                                        : isWrongSelection
                                                                            ? 'border-[#EF4444] bg-[#FEE2E2] text-[#991B1B]'
                                                                            : isSelected
                                                                                ? 'border-[#2D8FFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                                                : 'border-[#E5EDF7] bg-white text-[#10131A] hover:border-[#B8DCFF]'
                                                                }`}
                                                            >
                                                                {option}
                                                            </button>
                                                        );
                                                    })}
                                                </div>
                                                {gradedAnswer && (
                                                    <p className={`mt-3 text-sm font-black ${gradedAnswer.correct ? 'text-[#166534]' : 'text-[#991B1B]'}`}>
                                                        {gradedAnswer.correct ? t('correctAnswer') : `${t('answerNeedsReview')} - ${t('correctAnswer')}: ${gradedAnswer.correct_answer}`}
                                                    </p>
                                                )}
                                            </div>
                                        );
                                    })}
                                    <button type="button" onClick={submitQuiz} disabled={quizLoading} className="inline-flex w-full items-center justify-center rounded-2xl bg-[#10131A] px-5 py-3 text-sm font-black text-white disabled:opacity-60">
                                        {t('validateAndEarnXp')}
                                    </button>
                                </div>
                            )}

                            {scoreResult && (
                                <div className="mt-5 rounded-2xl border border-[#B8DCFF] bg-[#EAF4FF] p-5">
                                    <div className="flex items-start gap-3">
                                        <CheckCircle2 className="mt-1 text-[#2D8FFF]" size={24} />
                                        <div>
                                            <h3 className="text-xl font-black text-[#10131A]">{scoreResult.title}</h3>
                                            <p className="mt-1 text-sm font-semibold text-[#6B7280]">{scoreResult.message}</p>
                                            <p className="mt-2 text-sm font-black text-[#2D8FFF]">
                                                {t('result')}: {Math.round(scoreResult.score_pct)}% - +{scoreResult.points_earned} XP
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    <aside className="space-y-6">
                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex items-center gap-3">
                                <div className="grid h-11 w-11 place-items-center rounded-2xl bg-[#EAF4FF] text-[#2D8FFF]">
                                    <Clock3 size={22} />
                                </div>
                                <div>
                                    <p className="text-sm font-black text-[#10131A]">{t('focusTimer')}</p>
                                    <p className="text-xs font-semibold text-[#6B7280]">{t('focusTimerHelp')}</p>
                                </div>
                            </div>

                            <div className="py-8 text-center">
                                <p className="text-xs font-black uppercase tracking-[0.18em] text-[#2D8FFF]">{phase === 'study' ? t('studySession') : t('pause')}</p>
                                <p className="mt-2 font-mono text-6xl font-black text-[#10131A]">{formatSeconds(secondsLeft)}</p>
                                {breakMessage && (
                                    <p className="mx-auto mt-3 max-w-xs text-sm font-black text-[#2D8FFF]">{breakMessage}</p>
                                )}
                                {breakUsed && phase === 'study' && (
                                    <p className="mx-auto mt-2 max-w-xs text-xs font-bold text-[#6B7280]">{t('breakUsed')}</p>
                                )}
                            </div>

                            <div className="h-2 rounded-full bg-[#E5EDF7]">
                                <div className="h-2 rounded-full bg-[#2D8FFF] transition-all duration-1000" style={{ width: `${progressPercent}%` }} />
                            </div>

                            <div className="mt-5 grid grid-cols-2 gap-2">
                                {!timerRunning ? (
                                    <button type="button" onClick={startTimer} className="rounded-2xl bg-[#2D8FFF] px-4 py-3 text-sm font-black text-white">
                                        {video?.embed_url ? t('playVideo') : t('start')}
                                    </button>
                                ) : (
                                    <button type="button" onClick={pauseTimer} className="rounded-2xl border border-[#E5EDF7] bg-white px-4 py-3 text-sm font-black text-[#10131A]">
                                        {t('pauseFiveMinutes')}
                                    </button>
                                )}
                                <button type="button" onClick={loadQuiz} disabled={quizLocked} className="rounded-2xl border border-[#B8DCFF] bg-[#EAF4FF] px-4 py-3 text-sm font-black text-[#2D8FFF] disabled:cursor-not-allowed disabled:opacity-60">
                                    {quizLocked ? t('quizLocked') : t('goToQuiz')}
                                </button>
                            </div>
                        </div>

                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex items-center gap-3">
                                <Sparkles className="text-[#2D8FFF]" size={22} />
                                <h2 className="text-lg font-black text-[#10131A]">{t('aiSummary')}</h2>
                            </div>
                            <p className="mt-3 text-sm font-semibold leading-6 text-[#6B7280]">
                                {t('aiSummaryBody')}
                            </p>
                        </div>

                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex items-center gap-3">
                                <BookOpenCheck className="text-[#2D8FFF]" size={22} />
                                <h2 className="text-lg font-black text-[#10131A]">{t('aiExercises')}</h2>
                            </div>
                            <p className="mt-3 text-sm font-semibold leading-6 text-[#6B7280]">
                                {t('aiExercisesBody')}
                            </p>
                            <button type="button" onClick={loadQuiz} disabled={quizLocked} className="mt-4 inline-flex w-full items-center justify-center rounded-2xl bg-[#EAF4FF] px-4 py-3 text-sm font-black text-[#2D8FFF] disabled:cursor-not-allowed disabled:opacity-60">
                                {quizLocked ? t('practiceAfterFocus') : t('startPractice')}
                            </button>
                        </div>

                        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                            <div className="flex items-center gap-3">
                                <Trophy className="text-[#2D8FFF]" size={22} />
                                <h2 className="text-lg font-black text-[#10131A]">{t('nextBestAction')}</h2>
                            </div>
                            <p className="mt-3 text-sm font-semibold leading-6 text-[#6B7280]">
                                {t('nextBestActionBody')}
                            </p>
                        </div>
                    </aside>
                </section>
            </div>
        </AppLayout>
    );
}
