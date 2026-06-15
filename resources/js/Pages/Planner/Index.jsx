import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import { motion } from 'framer-motion';
import { CalendarDays, ChevronLeft, ChevronRight, Clock, Filter, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import { LESSONS } from '@/data/lessons';
import { SUBJECT_COLORS } from '@/data/timetable';
import useI18n from '@/Hooks/useI18n';

function getInitialDay() {
    return dayKeyFromDate(new Date());
}

const displayDays = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
const dayLabels = {
    lundi: 'Lun',
    mardi: 'Mar',
    mercredi: 'Mer',
    jeudi: 'Jeu',
    vendredi: 'Ven',
    samedi: 'Sam',
    dimanche: 'Dim',
};

const dayLabelKeys = {
    lundi: 'dayMon',
    mardi: 'dayTue',
    mercredi: 'dayWed',
    jeudi: 'dayThu',
    vendredi: 'dayFri',
    samedi: 'daySat',
    dimanche: 'daySun',
};
const filters = [
    { key: 'all', labelKey: 'all' },
    { key: 'completed', labelKey: 'completed' },
    { key: 'in_progress', labelKey: 'inProgress' },
    { key: 'not_started', labelKey: 'notStarted' },
];

const viewModes = [
    { key: 'day', labelKey: 'day' },
    { key: 'week', labelKey: 'week' },
    { key: 'month', labelKey: 'month' },
];
const HOUR_ROW_HEIGHT = 88;

function addDays(date, days) {
    const next = new Date(date);
    next.setDate(next.getDate() + days);

    return next;
}

function startOfWeek(date) {
    const dayIndex = (date.getDay() + 6) % 7;

    return addDays(date, -dayIndex);
}

function dayKeyFromDate(date) {
    return displayDays[(date.getDay() + 6) % 7] ?? 'lundi';
}

function sameDate(left, right) {
    return left.toDateString() === right.toDateString();
}

function formatDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function parseSlot(slot) {
    const [start, end] = slot.split('-');
    const toHour = (value) => {
        const normalized = value.trim();
        const colonMatch = normalized.match(/(\d{1,2}):(\d{2})/);

        if (colonMatch) {
            return Number(colonMatch[1]) + Number(colonMatch[2]) / 60;
        }

        const match = normalized.match(/(\d+)h(\d+)?/);
        const hours = Number(match?.[1] ?? 8);
        const minutes = Number(match?.[2] ?? 0);

        return hours + minutes / 60;
    };

    return { start: toHour(start), end: toHour(end) };
}

function formatHourLabel(hour) {
    return `${Math.floor(hour).toString().padStart(2, '0')}:00`;
}

function buildTimeRows(sessions) {
    if (sessions.length === 0) {
        return Array.from({ length: 6 }, (_, index) => 15 + index);
    }

    const minStart = Math.max(0, Math.floor(Math.min(...sessions.map((session) => session.start))));
    const maxEnd = Math.min(24, Math.ceil(Math.max(...sessions.map((session) => session.end))));

    return Array.from({ length: Math.max(1, maxEnd - minStart) }, (_, index) => minStart + index);
}

function subjectColor(subject) {
    if (subject === 'SVT') return 'teal';
    if (subject === 'Physique-Chimie') return 'orange';
    if (subject === 'Mathématiques') return 'blue';
    if (['Français', 'Anglais'].includes(subject)) return 'amber';
    if (subject === 'Langue Arabe') return 'pink';
    if (subject === 'Philosophie') return 'violet';
    if (subject === 'Histoire-Géo') return 'red';
    if (subject === 'Économie') return 'green';

    return 'green';
}

function subjectSlug(subjectEn, subject) {
    if (subjectEn === 'Mathematics' || subject === 'Mathématiques') return 'math';
    if (subjectEn === 'Physics & Chemistry' || subject === 'Physique-Chimie') return 'pc';
    if (subjectEn === 'Life & Earth Sciences' || subject === 'SVT') return 'svt';
    if (subjectEn === 'French' || subject === 'Français') return 'francais';
    if (subjectEn === 'History-Geography' || subject === 'Histoire-Géographie') return 'histoire-geographie';
    if (subjectEn === 'English' || subject === 'Anglais') return 'anglais';
    if (subjectEn === 'Philosophy' || subject === 'Philosophie') return 'philo';
    if (subjectEn === 'Arabic Language & Literature' || subject === 'Langue Arabe') return 'arabe';
    if (subjectEn === 'Islamic Education') return 'islamic';
    if (subjectEn === 'Computer Science') return 'informatique';
    if (subjectEn === 'Economics & Management' || subject === 'Économie') return 'economie';

    return subject?.toLowerCase?.() ?? 'math';
}

function subjectLabel(subjectEn, subject, t) {
    const slug = subjectSlug(subjectEn, subject);
    const translated = t(`subject_${slug.replaceAll('-', '_')}`);

    return translated.startsWith('subject_') ? (subject ?? subjectEn ?? '') : translated;
}

function sessionProgress(session) {
    if (Number.isFinite(Number(session.entry.progress_percent))) {
        return Number(session.entry.progress_percent);
    }

    if (session.status === 'completed') return 100;
    if (session.status === 'in_progress') return 50;

    return 0;
}

function asArray(value) {
    if (Array.isArray(value)) {
        return value;
    }

    if (value && typeof value === 'object') {
        return Object.values(value);
    }

    return [];
}

function buildLearningHref(session) {
    const courseId = session.entry.course_id;

    if (!courseId) {
        return `/courses/planner-lessons/${session.lesson_id}`;
    }

    const params = new URLSearchParams({
        from: 'planner',
        lesson_id: session.lesson_id ?? '',
        planner_event_id: session.entry.planner_event_id ?? '',
    });

    if (session.entry.chapter) params.set('chapter', session.entry.chapter);
    if (session.entry.lesson_name || session.entry.label) {
        params.set('lesson_title', session.entry.lesson_name ?? session.entry.label);
    }
    if (session.entry.course_video?.title) {
        params.set('video_title', session.entry.course_video.title);
    }

    return `/courses/${courseId}?${params.toString()}`;
}

function normalizeApiSessions(apiSessions, progressByLesson = {}) {
    return asArray(apiSessions).map((session) => {
        const date = new Date(`${session.date}T00:00:00`);
        const day = dayKeyFromDate(date);
        const lessonIds = asArray(session.lesson_ids);
        const lessons = lessonIds
            .map((id) => (LESSONS[session.subject] ?? []).find((lesson) => lesson.id === id) ?? {
                id,
                title: session.label || session.subject,
                chapter: session.session_number ?? session.chapter ?? 1,
            })
            .filter(Boolean);
        const slot = session.slot || `${session.start}-${session.end}`;
        const parsed = parseSlot(slot);
        const lessonId = lessonIds[0];
        const lessonProgress = progressByLesson[lessonId] ?? {};
        const quizUnlocked = Boolean(lessonProgress.quiz_unlocked_at || lessonProgress.quiz_unlocked || session.quiz_unlocked);
        const videoCompleted = Boolean(lessonProgress.completed_at || lessonProgress.video_completed);
        const mergedStatus = session.status === 'completed' || lessonProgress.status === 'completed'
            ? 'completed'
            : lessonProgress.status ?? session.status ?? 'not_started';
        const completionPercent = Number(lessonProgress.completion_percent ?? session.progress_percent ?? 0);

        return {
            id: session.id,
            day,
            dayIndex: displayDays.indexOf(day),
            date,
            date_key: formatDateKey(date),
            entry: {
                subject: session.subject,
                label: session.label || session.subject,
                slot,
                color: subjectColor(session.subject),
                type: session.type ?? 'lesson',
                coefficient: session.coefficient,
                subject_name: session.subject_name,
                subject_en: session.subject_en,
                subject_icon: session.subject_icon,
                chapter: session.chapter,
                session_number: session.session_number,
                exam_context: session.exam_context,
                exam_weight: session.exam_weight,
                weakness_score: session.weakness_score,
                exam_date_proximity: session.exam_date_proximity,
                unfinished_lessons: session.unfinished_lessons,
                priority_score: session.priority_score,
                xp_reward: session.xp_reward,
                next_lesson: session.next_lesson,
                progress_percent: completionPercent,
                lesson_name: session.lesson_name,
                planner_event_id: session.planner_event_id,
                course_id: session.course_id,
                exercise_id: session.exercise_id,
                exercise_set_id: session.exercise_set_id,
                quiz_id: session.quiz_id,
                objectives: Array.isArray(session.objectives) ? session.objectives : [],
                resources: session.resources ?? {},
                teacher: session.teacher,
                class_time: session.class_time,
                revision_time: session.revision_time,
                estimated_completion_minutes: session.estimated_completion_minutes,
                summary: session.summary,
                pdf_url: session.pdf_url,
                course_video: session.course_video,
                video_completed: videoCompleted,
                quiz_unlocked: quizUnlocked,
                watched_seconds: lessonProgress.watched_seconds,
                duration_seconds: lessonProgress.duration_seconds,
                focus_percentage: lessonProgress.focus_percentage,
            },
            lessons,
            lesson_id: lessonId,
            status: mergedStatus,
            type: session.type ?? 'lesson',
            is_day_off: Boolean(session.is_day_off),
            timezone: session.timezone ?? 'Africa/Casablanca',
            minutes_studied: session.minutes_studied ?? 0,
            progress_percent: completionPercent,
            start: session.start ? parseSlot(`${session.start}-${session.end ?? session.start}`).start : parsed.start,
            end: session.end ? parseSlot(`${session.start ?? session.end}-${session.end}`).end : parsed.end,
        };
    });
}

function PlannerSkeleton() {
    return (
        <div className="grid gap-4 p-5">
            {Array.from({ length: 4 }, (_, index) => (
                <div key={index} className="h-24 animate-pulse rounded-3xl bg-[#F1F0FF]" />
            ))}
        </div>
    );
}

export default function PlannerIndex() {
    const { t, locale } = useI18n();
    const [currentTime, setCurrentTime] = useState(() => new Date());
    const [activeDay, setActiveDay] = useState(getInitialDay);
    const [selectedDate, setSelectedDate] = useState(() => new Date());
    const [viewMode, setViewMode] = useState('week');
    const [selectedSession, setSelectedSession] = useState(null);
    const [activeFilter, setActiveFilter] = useState('all');
    const [query, setQuery] = useState('');
    const [progress, setProgress] = useState({});
    const [stats, setStats] = useState(null);
    const [apiSessions, setApiSessions] = useState([]);
    const [plannerProfile, setPlannerProfile] = useState(null);
    const [loadingPlanner, setLoadingPlanner] = useState(true);
    const weekStart = useMemo(() => startOfWeek(selectedDate), [selectedDate]);
    const weekDates = useMemo(() => displayDays.map((_, index) => addDays(weekStart, index)), [weekStart]);
    const monthDates = useMemo(() => {
        const first = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
        const gridStart = startOfWeek(first);

        return Array.from({ length: 42 }, (_, index) => addDays(gridStart, index));
    }, [selectedDate]);
    const sessionRange = useMemo(() => {
        if (viewMode === 'month') {
            const first = new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1);
            const from = startOfWeek(first);
            return { from, to: addDays(from, 41) };
        }

        return { from: weekStart, to: addDays(weekStart, 6) };
    }, [selectedDate, viewMode, weekStart]);
    const sessions = useMemo(() => normalizeApiSessions(apiSessions, progress), [apiSessions, progress]);
    const filteredSessions = useMemo(() => sessions.filter((session) => {
        if (activeFilter !== 'all') {
            if (['completed', 'in_progress', 'not_started'].includes(activeFilter)) {
                if (session.status !== activeFilter) return false;
            } else if (session.type !== activeFilter) {
                return false;
            }
        }

        const search = query.trim().toLowerCase();
        if (!search) return true;

        return [
            session.entry.subject,
            session.entry.subject_en,
            session.entry.subject_name,
            session.entry.label,
            session.entry.lesson_name,
            session.entry.slot,
            ...session.lessons.map((lesson) => lesson.title),
        ].filter(Boolean).some((value) => value.toLowerCase().includes(search));
    }), [activeFilter, query, sessions]);
    const visibleDays = viewMode === 'day' ? [activeDay] : displayDays;
    const selectedDateKey = formatDateKey(selectedDate);
    const activeDaySessions = useMemo(
        () => filteredSessions.filter((session) => session.date_key === selectedDateKey),
        [filteredSessions, selectedDateKey],
    );
    const selectedSessionFromList = selectedSession
        ? filteredSessions.find((session) => session.id === selectedSession.id) ?? null
        : null;
    const panelSession = selectedSessionFromList ?? activeDaySessions[0] ?? null;
    const monthLabel = selectedDate.toLocaleDateString(locale, { month: 'long', year: 'numeric' });
    const timeRows = useMemo(() => buildTimeRows(filteredSessions), [filteredSessions]);
    const firstHour = timeRows[0] ?? 8;
    const lastHour = (timeRows[timeRows.length - 1] ?? firstHour) + 1;
    const gridHeight = timeRows.length * HOUR_ROW_HEIGHT;
    const todayDateKey = formatDateKey(currentTime);
    const currentHour = currentTime.getHours() + currentTime.getMinutes() / 60;

    const changePeriod = (direction) => {
        const step = direction === 'next' ? 1 : -1;
        const nextDate = new Date(selectedDate);

        if (viewMode === 'month') {
            nextDate.setMonth(nextDate.getMonth() + step);
        } else {
            nextDate.setDate(nextDate.getDate() + step * (viewMode === 'week' ? 7 : 1));
        }

        setSelectedDate(nextDate);
        setActiveDay(dayKeyFromDate(nextDate));
        setSelectedSession(null);
    };

    useEffect(() => {
        const cacheKey = `planner:${formatDateKey(sessionRange.from)}:${formatDateKey(sessionRange.to)}`;
        const cached = window.sessionStorage?.getItem(cacheKey);

        if (cached) {
            try {
                const data = JSON.parse(cached);
                setApiSessions(asArray(data.sessions));
                setPlannerProfile(data.profile ?? null);
                setProgress(data.progress ?? {});
                setStats(data.stats ?? null);
                setLoadingPlanner(false);
            } catch {
                window.sessionStorage?.removeItem(cacheKey);
            }
        } else {
            setLoadingPlanner(true);
        }

        const controller = new AbortController();

        axios.get('/api/planner/sessions', {
            params: {
                from: formatDateKey(sessionRange.from),
                to: formatDateKey(sessionRange.to),
            },
            silent: true,
            signal: controller.signal,
        })
            .then((response) => {
                const data = response.data.data ?? {};
                setApiSessions(asArray(data.sessions));
                setPlannerProfile(data.profile ?? null);
                setProgress(data.progress ?? {});
                setStats(data.stats ?? null);
                window.sessionStorage?.setItem(cacheKey, JSON.stringify({ ...data, sessions: asArray(data.sessions) }));
            })
            .catch((error) => {
                if (error.code !== 'ERR_CANCELED') {
                    setApiSessions([]);
                }
            })
            .finally(() => setLoadingPlanner(false));

        return () => controller.abort();
    }, [sessionRange.from, sessionRange.to]);

    useEffect(() => {
        const timer = window.setInterval(() => setCurrentTime(new Date()), 60_000);

        return () => window.clearInterval(timer);
    }, []);

    const completedLessons = Object.values(progress).filter((item) => item.status === 'completed').length;
    const activeLessons = Object.values(progress).filter((item) => item.status === 'in_progress').length;
    const totalMinutes = Object.values(progress).reduce((total, item) => total + Number(item.minutes_studied ?? 0), 0);
    const completedToday = activeDaySessions.filter((session) => session.status === 'completed').length;
    const dayProgress = activeDaySessions.length > 0 ? Math.round((completedToday / activeDaySessions.length) * 100) : 0;

    return (
        <AppLayout title={t('planner')}>
            <Head title={`${t('planner')} — Dirassa AI`} />

            <div className="rounded-[1.75rem] border border-[#E5E3FF] bg-white shadow-[0_20px_60px_-36px_rgba(30,27,75,0.35)]">
                <div className="grid lg:grid-cols-[minmax(220px,0.34fr)_minmax(0,0.66fr)] xl:grid-cols-[20%_minmax(0,60%)_20%]">
                    <aside className="border-b border-[#E5E3FF] bg-[#F8F7FF] p-4 lg:border-b-0 lg:border-r">
                        <div className="flex items-center gap-3">
                            <div className="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white shadow-dashboard-sm">
                                <CalendarDays size={22} />
                            </div>
                            <div>
                                <p className="text-xs font-black uppercase tracking-[0.2em] text-[#5B6CF9]">{t('studyPlanner')}</p>
                                <h1 className="text-xl font-black text-[#1E1B4B]">{t('planner')}</h1>
                            </div>
                        </div>

                        <div className="mt-5 rounded-[1.4rem] border border-[#E5E3FF] bg-white p-3 shadow-sm">
                            <div className="flex items-center justify-between">
                                <button type="button" onClick={() => changePeriod('previous')} aria-label={t('previousPeriod')} title={t('previousPeriod')} className="rounded-xl p-2 text-[#6B7280] hover:bg-[#F8F7FF]"><ChevronLeft size={16} /></button>
                                <p className="text-sm font-black capitalize text-[#1E1B4B]">{monthLabel}</p>
                                <button type="button" onClick={() => changePeriod('next')} aria-label={t('nextPeriod')} title={t('nextPeriod')} className="rounded-xl p-2 text-[#6B7280] hover:bg-[#F8F7FF]"><ChevronRight size={16} /></button>
                            </div>
                            <div className="mt-4 grid grid-cols-7 gap-1 text-center text-[10px] font-black uppercase text-[#9CA3AF]">
                                {displayDays.map((day) => <span key={day}>{t(dayLabelKeys[day])}</span>)}
                            </div>
                            <div className="mt-2 grid grid-cols-7 gap-1 text-center text-xs font-bold">
                                {monthDates.map((date) => {
                                    const isActive = sameDate(date, selectedDate);
                                    const inMonth = date.getMonth() === selectedDate.getMonth();

                                    return (
                                        <button
                                            key={formatDateKey(date)}
                                            type="button"
                                            aria-label={t('chooseDate', { date: date.toLocaleDateString(locale) })}
                                            title={t('chooseDate', { date: date.toLocaleDateString(locale) })}
                                            onClick={() => {
                                                setSelectedDate(date);
                                                setActiveDay(dayKeyFromDate(date));
                                                setSelectedSession(null);
                                            }}
                                            className={`h-8 rounded-xl ${isActive ? 'bg-[#5B6CF9] text-white' : inMonth ? 'text-[#1E1B4B] hover:bg-[#F8F7FF]' : 'text-[#CBD5E1]'}`}
                                        >
                                            {date.getDate()}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="mt-4 space-y-3">
                            {plannerProfile?.selected_subjects?.length > 0 && (
                                <div className="rounded-[1.4rem] border border-[#E5E3FF] bg-white p-3 shadow-sm">
                                    <p className="text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">
                                        {plannerProfile.bac_year === 1 ? t('firstYearBac') : t('secondYearBac')}
                                    </p>
                                    <div className="mt-2 space-y-1 text-xs font-bold text-[#6B7280]">
                                        {plannerProfile.track && <p>{t('track')}: {plannerProfile.track.replaceAll('_', ' ')}</p>}
                                        {plannerProfile.city && <p>{t('city')}: {plannerProfile.city}</p>}
                                        {plannerProfile.target_grade && <p>{t('target')}: {plannerProfile.target_grade}/20</p>}
                                        {plannerProfile.arrival_home_time && <p>{t('arrivalHome')}: {plannerProfile.arrival_home_time}</p>}
                                    </div>
                                    <div className="mt-3 space-y-2">
                                        {plannerProfile.selected_subjects.map((subject) => (
                                            <div key={subject.en} className="flex items-center justify-between gap-2 rounded-2xl bg-[#F8F7FF] px-3 py-2">
                                                <span className="min-w-0 truncate text-xs font-black text-[#1E1B4B]">{subject.icon} {subjectLabel(subject.en, subject.name, t)}</span>
                                                {subject.coeff && <span className="shrink-0 rounded-full bg-[#EDE9FE] px-2 py-0.5 text-[10px] font-black text-[#5B6CF9]">×{subject.coeff}</span>}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {[
                                [t('lessonsCompleted'), completedLessons],
                                [t('inProgress'), activeLessons],
                                [t('minutesStudied'), totalMinutes],
                                [t('points'), stats ? `${stats.total_points} ${t('points')}` : '...'],
                            ].map(([label, value]) => (
                                <div key={label} className="rounded-[1.15rem] border border-[#E5E3FF] bg-white p-3 shadow-sm">
                                    <p className="text-xs font-bold text-[#6B7280]">{label}</p>
                                    <p className="mt-1 text-2xl font-black text-[#1E1B4B]">{value}</p>
                                </div>
                            ))}
                        </div>
                    </aside>

                    <section className="flex min-w-0 flex-col bg-white">
                        <div className="shrink-0 border-b border-[#E5E3FF] p-4">
                            <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                                <div>
                                    <p className="text-xs font-black uppercase tracking-[0.22em] text-[#5B6CF9]">{t('plannerBadge')}</p>
                                    <h2 className="mt-2 text-3xl font-black text-[#1E1B4B]">{t('plannerTitle')}</h2>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    {viewModes.map((mode) => (
                                        <button
                                            key={mode.key}
                                            type="button"
                                            onClick={() => setViewMode(mode.key)}
                                            className={`rounded-xl px-4 py-2 text-sm font-black ${viewMode === mode.key ? 'bg-[#5B6CF9] text-white' : 'bg-[#F8F7FF] text-[#6B7280]'}`}
                                        >
                                            {t(mode.labelKey)}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-5 grid gap-3">
                                <label className="flex w-full items-center gap-2 rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-4 py-3 transition focus-within:border-[#2D8FFF] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#2D8FFF]/10">
                                    <Search size={16} className="text-[#9CA3AF]" />
                                    <input
                                        id="planner-search"
                                        name="planner_search"
                                        type="search"
                                        value={query}
                                        onChange={(event) => setQuery(event.target.value)}
                                        placeholder={t('searchPlanner')}
                                        className="min-w-0 flex-1 bg-transparent text-sm font-semibold text-[#10131A] outline-none placeholder:text-[#9CA3AF]"
                                    />
                                </label>
                                <div className="pb-1">
                                    <div className="flex flex-wrap gap-2">
                                        {filters.map((filter) => (
                                            <button
                                                key={filter.key}
                                                type="button"
                                                onClick={() => setActiveFilter(filter.key)}
                                                className={`inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-black transition ${activeFilter === filter.key ? 'bg-[#1E1B4B] text-white' : 'bg-[#F8F7FF] text-[#6B7280]'}`}
                                            >
                                                {filter.key === 'all' && <Filter size={13} />}
                                                {t(filter.labelKey)}
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {loadingPlanner && apiSessions.length === 0 ? (
                            <PlannerSkeleton />
                        ) : viewMode === 'month' ? (
                            <div className="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                                {monthDates.filter((date) => date.getMonth() === selectedDate.getMonth()).map((date) => {
                                    const day = dayKeyFromDate(date);
                                    const dateKey = formatDateKey(date);
                                    const daySessions = filteredSessions.filter((session) => session.date_key === dateKey);

                                    return (
                                        <button
                                            key={formatDateKey(date)}
                                            type="button"
                                            aria-label={t('viewSessionsForDate', { date: date.toLocaleDateString(locale) })}
                                            title={t('viewSessionsForDate', { date: date.toLocaleDateString(locale) })}
                                            onClick={() => {
                                                setSelectedDate(date);
                                                setActiveDay(day);
                                                setViewMode('day');
                                                setSelectedSession(null);
                                            }}
                                            className={`rounded-3xl border bg-white p-4 text-left transition hover:border-[#5B6CF9] ${sameDate(date, selectedDate) ? 'border-[#5B6CF9] shadow-dashboard-sm' : 'border-[#E5E3FF]'}`}
                                        >
                                            <p className="text-xs font-black uppercase text-[#6B7280]">{t(dayLabelKeys[day])}</p>
                                            <p className="mt-1 text-2xl font-black text-[#1E1B4B]">{date.getDate()}</p>
                                            <p className="mt-2 text-xs font-bold text-[#6B7280]">{t('sessionsCount', { count: daySessions.length })}</p>
                                            <div className="mt-3 space-y-2">
                                                {daySessions.slice(0, 3).map((session) => (
                                                    <span key={session.id} className="block truncate rounded-xl bg-[#F8F7FF] px-3 py-2 text-xs font-bold text-[#1E1B4B]">
                                                        {session.entry.label}
                                                    </span>
                                                ))}
                                            </div>
                                        </button>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="min-h-0 flex-1 overflow-visible">
                                <div className="min-w-0">
                                    <div className="sticky top-0 z-10 grid border-b border-[#E5E3FF] bg-[#F8F7FF]/95 backdrop-blur" style={{ gridTemplateColumns: `3.75rem repeat(${visibleDays.length}, minmax(0, 1fr))` }}>
                                        <div className="border-r border-[#E5E3FF] p-2 text-xs font-black text-[#9CA3AF]">{t('timeShort')}</div>
                                        {visibleDays.map((day) => {
                                            const index = displayDays.indexOf(day);
                                            const date = viewMode === 'day' ? selectedDate : weekDates[index];
                                            const isToday = formatDateKey(date) === todayDateKey;

                                            return (
                                                <button
                                                    key={day}
                                                    type="button"
                                                    aria-label={t('chooseDate', { date: `${t(dayLabelKeys[day])} ${date.toLocaleDateString(locale)}` })}
                                                    title={t('chooseDate', { date: `${t(dayLabelKeys[day])} ${date.toLocaleDateString(locale)}` })}
                                                    onClick={() => {
                                                        setActiveDay(day);
                                                        setSelectedDate(date);
                                                        setSelectedSession(null);
                                                    }}
                                                    className={`border-r border-[#E5E3FF] p-2 text-left transition ${activeDay === day ? 'bg-[#EEF2FF]' : isToday ? 'bg-[#ECFEFF]' : 'hover:bg-white'}`}
                                                >
                                                    <p className="text-xs font-black uppercase text-[#6B7280]">{t(dayLabelKeys[day])}</p>
                                                    <p className={`mt-1 inline-flex h-7 w-7 items-center justify-center rounded-full text-sm font-black ${activeDay === day ? 'bg-[#5B6CF9] text-white' : isToday ? 'bg-[#06B6D4] text-white' : 'text-[#1E1B4B]'}`}>
                                                        {date.getDate()}
                                                    </p>
                                                </button>
                                            );
                                        })}
                                    </div>

                                    <div className="grid" style={{ gridTemplateColumns: `3.75rem repeat(${visibleDays.length}, minmax(0, 1fr))` }}>
                                        <div className="bg-[#F8F7FF]">
                                            {timeRows.map((hour) => (
                                                <div key={hour} className="border-b border-[#E5E3FF] pr-2 pt-2 text-right text-[11px] font-bold text-[#9CA3AF]" style={{ height: HOUR_ROW_HEIGHT }}>
                                                    {formatHourLabel(hour)}
                                                </div>
                                            ))}
                                        </div>
                                        {visibleDays.map((day) => {
                                            const index = displayDays.indexOf(day);
                                            const columnDate = viewMode === 'day' ? selectedDate : weekDates[index];
                                            const columnDateKey = formatDateKey(columnDate);
                                            const isTodayColumn = columnDateKey === todayDateKey;
                                            const showCurrentTime = isTodayColumn && currentHour >= firstHour && currentHour <= lastHour;
                                            const currentTop = Math.max(0, (currentHour - firstHour) * HOUR_ROW_HEIGHT);
                                            const daySessions = filteredSessions.filter((session) => session.date_key === columnDateKey);

                                        return (
                                            <div key={day} className={`relative border-r border-[#E5E3FF] ${isTodayColumn ? 'bg-[#F8FEFF]' : 'bg-white'}`} style={{ height: gridHeight }}>
                                                {timeRows.map((hour) => (
                                                    <div key={hour} className="border-b border-[#F1F0FF]" style={{ height: HOUR_ROW_HEIGHT }} />
                                                ))}
                                                {showCurrentTime && (
                                                    <div className="pointer-events-none absolute left-0 right-0 z-20 flex items-center" style={{ top: currentTop }}>
                                                        <span className="h-2 w-2 -translate-x-1 rounded-full bg-[#EF4444]" />
                                                        <span className="h-[2px] flex-1 bg-[#EF4444]" />
                                                    </div>
                                                )}
                                                {daySessions.map((session) => {
                                                    const colors = SUBJECT_COLORS[session.entry.color] ?? SUBJECT_COLORS.blue;
                                                    const top = Math.max(0, (session.start - firstHour) * HOUR_ROW_HEIGHT);
                                                    const height = Math.max(34, (session.end - session.start) * HOUR_ROW_HEIGHT - 6);
                                                    const compact = height < 54;
                                                    const isCompleted = session.status === 'completed';

                                                    return (
                                                        <motion.button
                                                            key={session.id}
                                                            type="button"
                                                            aria-label={t('sessionCardLabel', { label: session.entry.label, slot: session.entry.slot })}
                                                            title={t('sessionCardLabel', { label: session.entry.label, slot: session.entry.slot })}
                                                            whileHover={{ scale: 1.02 }}
                                                            onClick={() => {
                                                                setActiveDay(day);
                                                                setSelectedDate(session.date);
                                                                setSelectedSession(session);
                                                            }}
                                                            className={`absolute left-1.5 right-1.5 overflow-hidden rounded-xl border text-left shadow-sm transition hover:shadow-md ${compact ? 'p-1.5' : 'p-2.5'} ${isCompleted ? 'border-[#86EFAC] bg-[#DCFCE7]' : ''}`}
                                                            style={{
                                                                top,
                                                                height,
                                                                background: isCompleted ? '#DCFCE7' : colors.bg,
                                                                borderColor: isCompleted ? '#86EFAC' : `${colors.dark}44`,
                                                                color: isCompleted ? '#166534' : colors.text,
                                                            }}
                                                        >
                                                            <p className="truncate text-[11px] font-black leading-tight">{isCompleted ? '✓ ' : ''}{subjectLabel(session.entry.subject_en, session.entry.subject, t)}</p>
                                                            <p className="mt-0.5 truncate text-[10px] font-bold leading-tight opacity-90">{session.entry.slot}</p>
                                                            {!compact && (
                                                                <>
                                                                    <p className="mt-1 line-clamp-1 text-[10px] font-bold leading-tight opacity-80">
                                                                        {session.entry.lesson_name ?? session.entry.label}
                                                                    </p>
                                                                    <p className="mt-1 truncate text-[10px] leading-tight opacity-80">
                                                                        {session.entry.quiz_unlocked ? t('quizUnlocked') : session.entry.video_completed ? t('videoDone') : t('watchVideo')} · {sessionProgress(session)}%
                                                                    </p>
                                                                </>
                                                            )}
                                                        </motion.button>
                                                    );
                                                })}
                                            </div>
                                        );
                                        })}
                                    </div>
                                </div>
                            </div>
                        )}
                    </section>

                    <aside className="border-t border-[#E5E3FF] bg-[#F8F7FF] p-4 lg:col-span-2 xl:col-span-1 xl:border-l xl:border-t-0">
                        <div className="rounded-[1.4rem] border border-[#E5E3FF] bg-white p-4 shadow-sm">
                            <p className="text-xs font-black uppercase tracking-[0.2em] text-[#5B6CF9]">{t(dayLabelKeys[activeDay])}</p>
                            <h3 className="mt-2 text-2xl font-black text-[#1E1B4B]">{t('dayDetail')}</h3>
                            <p className="mt-1 text-sm text-[#6B7280]">{t('dayProgressLine', { count: activeDaySessions.length, progress: dayProgress })}</p>
                            <div className="mt-4 h-2 rounded-full bg-[#E5E3FF]">
                                <div className="h-2 rounded-full bg-gradient-to-r from-[#5B6CF9] to-[#8B5CF6]" style={{ width: `${dayProgress}%` }} />
                            </div>
                        </div>

                        {panelSession && (
                            <div className="mt-4 rounded-[1.4rem] border border-[#E5E3FF] bg-white p-4 shadow-sm">
                                <p className="text-xs font-black uppercase tracking-[0.16em] text-[#5B6CF9]">{t('sessionLessons')}</p>
                                <h4 className="mt-2 text-xl font-black leading-tight text-[#1E1B4B]">{panelSession.entry.lesson_name ?? panelSession.entry.label}</h4>
                                <p className="mt-2 text-sm font-bold text-[#6B7280]">{subjectLabel(panelSession.entry.subject_en, panelSession.entry.subject, t)}</p>

                                <div className="mt-4 grid grid-cols-3 gap-2 text-center">
                                    {[
                                        [t('duration'), `${panelSession.entry.estimated_completion_minutes ?? '—'} ${t('minutesShort')}`],
                                        [t('teacher'), panelSession.entry.teacher ?? 'Dirassa AI'],
                                        [t('priority'), `${panelSession.entry.priority_score ?? '—'}/10`],
                                    ].map(([label, value]) => (
                                        <div key={label} className="rounded-2xl bg-[#F8F7FF] p-2">
                                            <p className="text-[10px] font-black uppercase text-[#9CA3AF]">{label}</p>
                                            <p className="mt-1 truncate text-xs font-black text-[#1E1B4B]">{value}</p>
                                        </div>
                                    ))}
                                </div>

                                <div className="mt-4">
                                    <div className="flex items-center justify-between text-xs font-black text-[#475569]">
                                        <span>{t('progress')}</span>
                                        <span>{sessionProgress(panelSession)}%</span>
                                    </div>
                                    <div className="mt-2 h-2 rounded-full bg-[#E5E3FF]">
                                        <div className="h-2 rounded-full bg-gradient-to-r from-[#5B6CF9] to-[#06B6D4]" style={{ width: `${sessionProgress(panelSession)}%` }} />
                                    </div>
                                </div>

                                {(panelSession.entry.objectives ?? []).length > 0 && (
                                    <div className="mt-3 rounded-[1.15rem] border border-[#E5E3FF] bg-white p-3">
                                        <p className="text-xs font-black uppercase tracking-[0.16em] text-[#5B6CF9]">{t('objectives')}</p>
                                        <ul className="mt-2 space-y-1 text-xs font-bold text-[#475569]">
                                            {panelSession.entry.objectives.map((objective) => <li key={objective}>• {objective}</li>)}
                                        </ul>
                                    </div>
                                )}

                                <div className="mt-3 grid gap-2">
                                    <Link
                                        href={buildLearningHref(panelSession)}
                                        className="rounded-2xl bg-[#5B6CF9] px-4 py-3 text-center text-sm font-black text-white shadow-[0_16px_34px_-22px_rgba(91,108,249,0.9)] transition hover:-translate-y-0.5 hover:bg-[#4F46E5]"
                                    >
                                        {sessionProgress(panelSession) > 0 ? t('resumeLesson') : t('continueLearning')}
                                    </Link>
                                    <Link
                                        href={`/subjects/${subjectSlug(panelSession.entry.subject_en, panelSession.entry.subject)}`}
                                        className="rounded-2xl bg-[#EDE9FE] px-4 py-3 text-center text-sm font-black text-[#5B6CF9]"
                                    >
                                        {t('openSubjectPage')}
                                    </Link>
                                    {panelSession.entry.exercise_id && (
                                        <Link
                                            href="/exercises"
                                            className="rounded-2xl bg-[#EAF4FF] px-4 py-3 text-center text-sm font-black text-[#2D8FFF]"
                                        >
                                            {t('exerciseNumber', { id: panelSession.entry.exercise_id })}
                                        </Link>
                                    )}
                                    {panelSession.entry.pdf_url && (
                                        <a
                                            href={panelSession.entry.pdf_url}
                                            className="rounded-2xl bg-[#F8F7FF] px-4 py-3 text-center text-sm font-black text-[#475569]"
                                        >
                                            {t('downloadPdf')}
                                        </a>
                                    )}
                                </div>
                            </div>
                        )}

                        <div className="mt-4 space-y-2">
                            {activeDaySessions.length === 0 && (
                                <div className="rounded-[1.3rem] border border-[#E5E3FF] bg-white p-4 text-center text-sm font-bold text-[#6B7280]">
                                    {t('freeDay')}
                                </div>
                            )}
                            {activeDaySessions.map((session) => {
                                const colors = SUBJECT_COLORS[session.entry.color] ?? SUBJECT_COLORS.blue;
                                const selected = selectedSessionFromList?.id === session.id;

                                return (
                                    <button
                                        key={session.id}
                                        type="button"
                                        aria-label={t('showSessionLabel', { label: session.entry.label, slot: session.entry.slot })}
                                        title={t('showSessionLabel', { label: session.entry.label, slot: session.entry.slot })}
                                        onClick={() => setSelectedSession(session)}
                                        className={`flex w-full items-center gap-3 rounded-2xl border bg-white p-3 text-left transition ${selected ? 'border-[#5B6CF9] shadow-[0_14px_34px_-24px_rgba(91,108,249,0.9)]' : 'border-[#E5E3FF] hover:border-[#C7D2FE]'}`}
                                    >
                                        <span className="h-9 w-1.5 rounded-full" style={{ background: colors.dark }} />
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-black text-[#1E1B4B]">{session.entry.label}</span>
                                            <span className="mt-0.5 flex items-center gap-1 text-xs font-bold text-[#6B7280]"><Clock size={12} /> {session.entry.slot}</span>
                                        </span>
                                        <span className={`h-2.5 w-2.5 rounded-full ${session.status === 'completed' ? 'bg-[#22C55E]' : session.status === 'in_progress' ? 'bg-[#5B6CF9]' : session.status === 'quiz_failed' ? 'bg-[#EF9F27]' : 'border border-[#9CA3AF]'}`} />
                                    </button>
                                );
                            })}
                        </div>
                    </aside>
                </div>
            </div>

        </AppLayout>
    );
}
