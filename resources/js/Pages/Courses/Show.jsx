import { Head, Link } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowLeft, BookOpen, CheckCircle2, ChevronRight, FileText, Loader2, PlayCircle, RefreshCw } from 'lucide-react';
import axios from 'axios';
import AppLayout from '../../Components/Layout/AppLayout';
import VideoMeta from '../../Components/Courses/VideoMeta';
import GenerateExercisePanel from '../../Components/Exercises/GenerateExercisePanel';
import { DifficultyBadge, SubjectBadge, PointsBadge } from '../../Components/UI/Badge';
import RemediationSuggestion from '../../Components/Exercises/RemediationSuggestion';
import { COURSE_FALLBACK_THUMBNAIL, safeThumbnailUrl } from '@/utils/courseThumbnail';
import useI18n from '@/Hooks/useI18n';

const OPTION_LETTERS = ['A', 'B', 'C', 'D'];

function ExerciseItem({ exercise }) {
    const { t } = useI18n();
    const [answer, setAnswer] = useState('');
    const [result, setResult] = useState(null);
    const [submitting, setSubmitting] = useState(false);
    const [selected, setSelected] = useState(null);

    const isQuiz = exercise.type === 'qcm' || exercise.type === 'quiz';
    const displayQuestion = exercise.question;

    const handleSubmit = async () => {
        const ans = isQuiz ? selected : answer;
        if (!ans) return;
        setSubmitting(true);
        try {
            const res = await axios.post(`/api/exercises/${exercise.id}/submit`, { answer: ans });
            setResult(res.data.data);
        } catch (err) {
            setResult({ error: err.response?.data?.message ?? err.friendly?.message ?? 'Erreur.' });
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className={`rounded-2xl border p-5 ${
            result
                ? result.is_correct
                    ? 'border-[#22C55E]/30 bg-[#F0FDF4]'
                    : result.error
                        ? 'border-[#F59E0B]/30 bg-[#FFFBEB]'
                        : 'border-[#EF4444]/30 bg-[#FEF2F2]'
                : 'border-[#E5EDF7] bg-white'
        }`}>
            <div className="mb-3 flex items-center gap-2">
                <DifficultyBadge difficulty={exercise.difficulty} />
                <PointsBadge points={exercise.points} />
            </div>

            <p className="mb-4 text-sm font-bold text-[#10131A]">{displayQuestion}</p>

            {!result && (
                <>
                    {isQuiz && exercise.options ? (
                        <div className="mb-4 space-y-2">
                            {exercise.options.map((opt, i) => (
                                <button
                                    key={i}
                                    type="button"
                                    onClick={() => setSelected(OPTION_LETTERS[i])}
                                    className={`w-full rounded-xl border px-4 py-2.5 text-left text-sm transition-colors ${
                                        selected === OPTION_LETTERS[i]
                                            ? 'border-[#2D8FFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                            : 'border-[#E5EDF7] bg-[#F7FAFF] text-[#10131A] hover:border-[#B8DCFF]'
                                    }`}
                                >
                                    <span className="mr-2 font-black">{OPTION_LETTERS[i]})</span>
                                    {opt}
                                </button>
                            ))}
                        </div>
                    ) : (
                        <textarea
                            rows={3}
                            value={answer}
                            onChange={(e) => setAnswer(e.target.value)}
                            placeholder={t('answerPlaceholder')}
                            className="mb-4 w-full resize-none rounded-xl border border-[#E5EDF7] bg-[#F7FAFF] px-4 py-3 text-sm font-semibold text-[#10131A] placeholder-[#9CA3AF] focus:border-[#2D8FFF] focus:outline-none"
                        />
                    )}
                    <button
                        type="button"
                        onClick={handleSubmit}
                        disabled={submitting || (!answer && !selected)}
                        className="flex items-center gap-2 rounded-xl bg-[#2D8FFF] px-4 py-2.5 text-sm font-black text-white transition hover:brightness-110 disabled:opacity-50"
                    >
                        {submitting && <Loader2 size={14} className="animate-spin" />}
                        {t('submit')}
                    </button>
                </>
            )}

            {result && (
                <div className="space-y-3">
                    {result.error ? (
                        <p className="font-semibold text-[#F59E0B]">{result.error}</p>
                    ) : (
                        <>
                            <div className={`flex items-center gap-2 font-semibold ${result.is_correct ? 'text-[#22C55E]' : 'text-[#EF4444]'}`}>
                                {result.is_correct ? `✓ ${t('goodAnswer')}` : `✗ ${t('wrongAnswer')}`}
                                {result.points_earned > 0 && (
                                    <span className="ml-auto text-[#2D8FFF]">+{result.points_earned} pts</span>
                                )}
                            </div>
                            {!result.is_correct && result.correct_answer && (
                                <p className="text-sm font-semibold text-[#10131A]">
                                    <span className="text-[#6B6B7A]">{t('correctAnswer')}</span> {result.correct_answer}
                                </p>
                            )}
                            {result.explanation && (
                                <p className="text-sm font-semibold text-[#6B7280]">{result.explanation}</p>
                            )}
                            {result.remediation_courses?.length > 0 && (
                                <RemediationSuggestion
                                    courses={result.remediation_courses}
                                    message={result.message}
                                />
                            )}
                        </>
                    )}
                </div>
            )}
        </div>
    );
}

export default function CourseShow({ courseId }) {
    const { t } = useI18n();
    const id = courseId || window.location.pathname.split('/').pop();
    const videoLanguage = 'ar';
    const plannerContext = useMemo(() => {
        const params = new URLSearchParams(window.location.search);

        if (params.get('from') !== 'planner') {
            return null;
        }

        return {
            lessonId: params.get('lesson_id'),
            plannerEventId: params.get('planner_event_id'),
            chapter: params.get('chapter'),
            lessonTitle: params.get('lesson_title'),
            videoTitle: params.get('video_title'),
        };
    }, []);

    const [course, setCourse] = useState(null);
    const [loading, setLoading] = useState(true);
    const [refreshing, setRefreshing] = useState(false);
    const [error, setError] = useState(null);
    const [exercises, setExercises] = useState([]);
    const [alternatives, setAlternatives] = useState([]);
    const [activeVideo, setActiveVideo] = useState(null);
    const [progressSaved, setProgressSaved] = useState(false);
    const [savingProgress, setSavingProgress] = useState(false);

    const fetchCourse = useCallback(async (language, showSpinner = true) => {
        if (showSpinner) setLoading(true);
        else setRefreshing(true);
        setError(null);

        try {
            const response = await axios.get(`/api/courses/${id}`, { params: { language } });
            const data = response.data.data;
            setCourse(data);
            setExercises(data.exercises ?? []);
            setAlternatives((data.video_bundle?.alternatives ?? []).filter((video) => video.validation_status === 'approved'));
            setActiveVideo(data.video_available ? (data.youtube_metadata ?? data.video_bundle?.primary ?? null) : null);
        } catch (err) {
            setError(err.friendly?.message ?? err.response?.data?.message ?? 'Impossible de charger ce cours.');
        } finally {
            setLoading(false);
            setRefreshing(false);
        }
    }, [id]);

    useEffect(() => {
        fetchCourse(videoLanguage);
    }, [fetchCourse]);

    const handleMarkWatched = async () => {
        if (!course) return;
        setSavingProgress(true);
        try {
            await axios.post(`/api/courses/${course.id}/progress`, {
                seconds_watched: (course.duration_minutes ?? 20) * 60,
                progress_percent: 100,
            });
            setProgressSaved(true);
        } catch (err) {
            setError(err.friendly?.message ?? 'Impossible d’enregistrer la progression.');
        } finally {
            setSavingProgress(false);
        }
    };

    const handleAlternativeSelect = (video) => {
        if (video.validation_status !== 'approved') return;

        setActiveVideo(video);
        setCourse((prev) => prev ? {
            ...prev,
            youtube_metadata: video,
            youtube_link: video.youtube_url,
            thumbnail_url: video.thumbnail,
        } : prev);
    };

    if (loading) {
        return (
            <AppLayout>
                <div className="flex h-64 items-center justify-center">
                    <Loader2 size={32} className="animate-spin text-[#2D8FFF]" />
                </div>
            </AppLayout>
        );
    }

    if (!course) {
        return (
            <AppLayout>
                <div className="rounded-[2rem] border border-[#E5EDF7] bg-white py-16 text-center shadow-dashboard-sm">
                    <p className="font-semibold text-[#6B7280]">{error ?? t('courseNotFound')}</p>
                    <Link href="/courses" className="mt-4 inline-flex text-sm font-black text-[#2D8FFF]">
                        {t('backToCourses')}
                    </Link>
                </div>
            </AppLayout>
        );
    }

    const hasApprovedVideo = Boolean(course.video_available && course.video_validation_status === 'approved');
    const embedUrl = hasApprovedVideo ? activeVideo?.embed_url : null;
    const displayTitle = videoLanguage === 'ar' && course.title_ar ? course.title_ar : course.title;
    const lessonTitle = plannerContext?.lessonTitle || displayTitle;
    const activeVideoTitle = activeVideo?.title || course.video_title || plannerContext?.videoTitle;

    return (
        <AppLayout title={lessonTitle}>
            <Head title={`${lessonTitle} — Dirassa AI`} />

            <div className="mx-auto max-w-6xl space-y-6">
                <Link href="/courses" className="inline-flex items-center gap-1.5 text-sm font-black text-[#2D8FFF] transition hover:brightness-110">
                    <ArrowLeft size={14} />
                    {t('backToCourses')}
                </Link>

                <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-6 shadow-dashboard-sm">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            {course.subject && <SubjectBadge name={course.subject.name} color={course.subject.color} />}
                            <DifficultyBadge difficulty={course.difficulty} />
                        </div>
                        <span className="rounded-2xl bg-[#ECFDF5] px-4 py-2 text-sm font-black text-[#047857]">
                            العربية فقط
                        </span>
                    </div>
                    {plannerContext && (
                        <p className="mb-2 text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">
                            {t('plannerLinkedCourse')}
                        </p>
                    )}
                    <h1 className="text-3xl font-black text-[#10131A]">{lessonTitle}</h1>
                    {plannerContext?.chapter && (
                        <p className="mt-2 text-sm font-black text-[#5B6CF9]">
                            {t('chapterLine', { chapter: plannerContext.chapter })}
                        </p>
                    )}
                    {plannerContext?.lessonTitle && plannerContext.lessonTitle !== displayTitle && (
                        <p className="mt-1 text-sm font-semibold text-[#6B7280]">
                            {t('courseReference', { course: displayTitle })}
                        </p>
                    )}
                    {course.description && (
                        <p className="mt-2 text-sm font-semibold text-[#6B7280]">{course.description}</p>
                    )}
                </div>

                {error && (
                    <div className="rounded-2xl border border-[#F59E0B]/30 bg-[#FFFBEB] px-4 py-3 text-sm font-semibold text-[#B45309]">
                        {error}
                    </div>
                )}

                {plannerContext && (
                    <div className="grid gap-3 rounded-[2rem] border border-[#DDE7FF] bg-gradient-to-br from-white via-[#F8FAFF] to-[#EEF4FF] p-5 shadow-dashboard-sm md:grid-cols-3">
                        <div className="rounded-2xl border border-white/80 bg-white/80 p-4">
                            <p className="text-[11px] font-black uppercase tracking-[0.16em] text-[#8B5CF6]">{t('chapterLabel')}</p>
                            <p className="mt-2 text-sm font-black text-[#10131A]">{plannerContext.chapter ?? '1'}</p>
                        </div>
                        <div className="rounded-2xl border border-white/80 bg-white/80 p-4 md:col-span-2">
                            <p className="text-[11px] font-black uppercase tracking-[0.16em] text-[#8B5CF6]">{t('lessonLabel')}</p>
                            <p className="mt-2 text-sm font-black text-[#10131A]">{lessonTitle}</p>
                            {activeVideoTitle && (
                                <p className="mt-2 flex items-center gap-1.5 text-xs font-bold text-[#475569]">
                                    <PlayCircle size={14} className="text-[#5B6CF9]" />
                                    {t('videoLine', { video: activeVideoTitle })}
                                </p>
                            )}
                        </div>
                    </div>
                )}

                {embedUrl ? (
                    <div className="overflow-hidden rounded-[2rem] border border-[#E5EDF7] bg-white shadow-dashboard-sm">
                        <div className="relative" style={{ paddingBottom: '56.25%' }}>
                            <iframe
                                src={embedUrl}
                                title={activeVideoTitle || lessonTitle}
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                allowFullScreen
                                className="absolute inset-0 h-full w-full"
                                style={{ border: 0 }}
                            />
                        </div>
                        <div className="space-y-3 px-4 py-3">
                            <VideoMeta metadata={activeVideo ?? course.youtube_metadata} />
                            <div className="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => fetchCourse(videoLanguage, false)}
                                    disabled={refreshing}
                                    className="inline-flex items-center gap-2 rounded-xl border border-[#E5EDF7] px-3 py-2 text-xs font-black text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#2D8FFF]"
                                >
                                    <RefreshCw size={14} className={refreshing ? 'animate-spin' : ''} />
                                    {t('refreshVideo')}
                                </button>
                                <button
                                    type="button"
                                    onClick={handleMarkWatched}
                                    disabled={savingProgress || progressSaved}
                                    className="inline-flex items-center gap-2 rounded-xl bg-[#22C55E] px-4 py-2 text-xs font-black text-white hover:brightness-110 disabled:opacity-60"
                                >
                                    {savingProgress ? <Loader2 size={14} className="animate-spin" /> : <CheckCircle2 size={14} />}
                                    {progressSaved ? t('courseCompleted') : t('markCompleted')}
                                </button>
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="rounded-[2rem] border border-dashed border-[#E5EDF7] bg-white px-6 py-12 text-center shadow-dashboard-sm">
                        <p className="font-semibold text-[#6B7280]">
                            Arabic video pending verification. We only show videos that match this exact course.
                        </p>
                        <button
                            type="button"
                            onClick={() => fetchCourse(videoLanguage, false)}
                            className="mt-4 rounded-xl bg-[#2D8FFF] px-4 py-2 text-sm font-black text-white"
                        >
                            {t('searchAgain')}
                        </button>
                    </div>
                )}

                <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                    <h2 className="flex items-center gap-2 text-lg font-black text-[#10131A]">
                        <FileText size={18} className="text-[#5B6CF9]" />
                        {t('courseResources')}
                    </h2>
                    <div className="mt-4 grid gap-3 md:grid-cols-3">
                        <div className="rounded-2xl bg-[#F7FAFF] p-4">
                            <p className="text-xs font-black uppercase tracking-[0.14em] text-[#6B7280]">{t('videoLabel')}</p>
                            <p className="mt-2 line-clamp-2 text-sm font-black text-[#10131A]">{activeVideoTitle || course.video_message || t('videoUnavailable')}</p>
                        </div>
                        <div className="rounded-2xl bg-[#F7FAFF] p-4">
                            <p className="text-xs font-black uppercase tracking-[0.14em] text-[#6B7280]">{t('exercises')}</p>
                            <p className="mt-2 text-sm font-black text-[#10131A]">{exercises.length} {t('exercisesCount')}</p>
                        </div>
                        <div className="rounded-2xl bg-[#F7FAFF] p-4">
                            <p className="text-xs font-black uppercase tracking-[0.14em] text-[#6B7280]">{t('lessonPdf')}</p>
                            {course.pdf_url ? (
                                <a href={course.pdf_url} className="mt-2 inline-flex text-sm font-black text-[#2D8FFF]">
                                    {t('openPdf')}
                                </a>
                            ) : (
                                <p className="mt-2 text-sm font-bold text-[#6B7280]">{t('noPdfAttached')}</p>
                            )}
                        </div>
                    </div>
                </div>

                {alternatives.length > 0 && (
                    <div className="rounded-[2rem] border border-[#E5EDF7] bg-white p-5 shadow-dashboard-sm">
                        <h2 className="mb-3 text-sm font-black uppercase tracking-[0.16em] text-[#6B7280]">
                            {t('recommendedTeachers')}
                        </h2>
                        <div className="grid gap-3 md:grid-cols-3">
                            {alternatives.map((video) => (
                                <button
                                    key={video.id}
                                    type="button"
                                    onClick={() => handleAlternativeSelect(video)}
                                    className="flex items-center gap-3 rounded-2xl border border-[#E5EDF7] bg-[#F7FAFF] p-3 text-left transition hover:border-[#B8DCFF]"
                                >
                                    {safeThumbnailUrl(video.thumbnail) !== COURSE_FALLBACK_THUMBNAIL ? (
                                        <img
                                            src={safeThumbnailUrl(video.thumbnail)}
                                            alt={video.title}
                                            onError={(event) => {
                                                event.currentTarget.src = COURSE_FALLBACK_THUMBNAIL;
                                            }}
                                            className="h-14 w-24 rounded-xl object-cover"
                                        />
                                    ) : (
                                        <div className="flex h-14 w-24 shrink-0 items-center rounded-xl bg-gradient-to-br from-[#2D8FFF] to-[#1E1B4B] p-2 text-[10px] font-black leading-tight text-white">
                                            <span className="line-clamp-3">{video.title}</span>
                                        </div>
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className="line-clamp-2 text-xs font-black text-[#10131A]">{video.title}</p>
                                        <p className="mt-1 text-[11px] font-semibold text-[#6B7280]">{video.channel}</p>
                                    </div>
                                    <ChevronRight size={16} className="text-[#2D8FFF]" />
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                <GenerateExercisePanel
                    courseId={course.id}
                    courseName={course.title}
                    subject={course.subject}
                    lessonContext={plannerContext}
                    onGenerated={(newEx) => setExercises((prev) => [...prev, ...newEx])}
                />

                {exercises.length > 0 && (
                    <div className="space-y-4">
                        <h2 className="flex items-center gap-2 text-lg font-black text-[#10131A]">
                            <BookOpen size={18} className="text-[#2D8FFF]" />
                            Exercices ({exercises.length})
                        </h2>
                        {exercises.map((ex) => (
                            <ExerciseItem key={ex.id} exercise={ex} />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
