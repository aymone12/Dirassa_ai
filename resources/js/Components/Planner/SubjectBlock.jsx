import { useState } from 'react';
import { LESSONS } from '@/data/lessons';
import { SUBJECT_COLORS } from '@/data/timetable';

const STATUS_ICONS = {
    not_started: '○',
    in_progress: '◑',
    completed: '✓',
    quiz_failed: '!',
};

const STATUS_COLORS = {
    not_started: '#6B6B7A',
    in_progress: '#F5A623',
    completed: '#22C55E',
    quiz_failed: '#EF9F27',
};

export default function SubjectBlock({ entry, progress, onLessonClick }) {
    const [open, setOpen] = useState(true);
    const lessons = LESSONS[entry.subject] ?? [];
    const colorSet = SUBJECT_COLORS[entry.color] ?? SUBJECT_COLORS.blue;

    return (
        <div className="overflow-hidden rounded-2xl border border-white/[0.06] bg-white/[0.03]">
            <button type="button" onClick={() => setOpen((value) => !value)} className="flex w-full items-center justify-between px-5 py-4">
                <div className="flex flex-wrap items-center gap-3 text-left">
                    <span className="rounded-lg px-3 py-1 text-xs font-black" style={{ background: `${colorSet.dark}22`, color: colorSet.dark }}>
                        {entry.subject}
                    </span>
                    <span className="text-sm text-[#6B6B7A]">{entry.slot} · {entry.label} · {lessons.length} leçons</span>
                </div>
                <span className={`text-[#6B6B7A] transition ${open ? 'rotate-180' : ''}`}>▾</span>
            </button>

            {open && (
                <div className="space-y-2 px-4 pb-4">
                    {lessons.length === 0 && <p className="px-2 text-sm text-[#6B6B7A]">Aucune leçon disponible pour cette matière.</p>}
                    {lessons.map((lesson) => {
                        const lessonProgress = progress[lesson.id] ?? null;
                        const status = lessonProgress?.status ?? 'not_started';

                        return (
                            <button
                                key={lesson.id}
                                type="button"
                                onClick={() => onLessonClick({
                                    lessonId: lesson.id,
                                    title: lesson.title,
                                    subject: entry.subject,
                                    chapter: lesson.chapter,
                                })}
                                className="flex w-full items-center gap-3 rounded-xl border border-white/[0.05] bg-white/[0.03] px-4 py-3 text-left transition hover:bg-white/[0.07]"
                            >
                                <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg font-mono text-xs" style={{ background: `${colorSet.dark}18`, color: colorSet.dark }}>
                                    {lesson.chapter}
                                </span>
                                <span className="min-w-0 flex-1 text-sm text-[#F0EEE8]">{lesson.title}</span>
                                <span className="shrink-0 text-xs" style={{ color: STATUS_COLORS[status] }}>
                                    {STATUS_ICONS[status]}
                                    {lessonProgress?.minutes_studied > 0 && <span className="ml-1 text-[#6B6B7A]">{lessonProgress.minutes_studied}min</span>}
                                </span>
                                {status === 'in_progress' && (
                                    <span className="shrink-0 rounded-full bg-[#F5A62322] px-2 py-0.5 text-xs text-[#F5A623]">
                                        Continuer →
                                    </span>
                                )}
                                {status === 'quiz_failed' && (
                                    <span className="shrink-0 rounded-full bg-[#EF9F2722] px-2 py-0.5 text-xs text-[#EF9F27]">
                                        Quiz à refaire
                                    </span>
                                )}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
