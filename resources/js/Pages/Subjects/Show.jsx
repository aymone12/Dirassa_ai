import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import { Bot, BookOpen, CheckCircle2, Clock, FileQuestion, PlayCircle, Trophy } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';

function SessionCard({ title, session }) {
    if (!session) return null;

    return (
        <div className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm">
            <p className="text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">{title}</p>
            <h3 className="mt-2 text-xl font-black text-[#1E1B4B]">{session.title}</h3>
            <p className="mt-1 text-sm font-semibold text-[#6B7280]">{session.chapter} · Session {session.session_number}</p>
            <div className="mt-4 flex flex-wrap gap-2">
                <span className="rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black text-[#5B6CF9]">{session.status}</span>
                {session.scheduled_start && <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-xs font-black text-[#6B7280]">{session.scheduled_start} - {session.scheduled_end}</span>}
            </div>
        </div>
    );
}

export default function SubjectShow({ subject }) {
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        setLoading(true);
        axios.get(`/api/subjects/${subject}/learning-page`)
            .then((response) => setData(response.data.data))
            .catch((err) => setError(err.response?.data?.message ?? 'Impossible de charger cette matière.'))
            .finally(() => setLoading(false));
    }, [subject]);

    if (loading) {
        return (
            <AppLayout title="Matière">
                <div className="rounded-3xl border border-[#E5E3FF] bg-white p-10 text-center font-bold text-[#6B7280]">Chargement...</div>
            </AppLayout>
        );
    }

    if (error || !data) {
        return (
            <AppLayout title="Matière">
                <div className="rounded-3xl border border-[#FCA5A5] bg-white p-10 text-center font-bold text-[#B91C1C]">{error}</div>
            </AppLayout>
        );
    }

    const current = data.current_session;

    return (
        <AppLayout title={data.subject.name}>
            <Head title={`${data.subject.name} — Dirassa AI`} />

            <div className="mx-auto max-w-7xl space-y-6">
                <section className="rounded-[2rem] border border-[#E5E3FF] bg-white p-6 shadow-dashboard-md">
                    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div>
                            <p className="text-xs font-black uppercase tracking-[0.22em] text-[#5B6CF9]">Learning Page</p>
                            <h1 className="mt-2 text-4xl font-black text-[#1E1B4B]">{data.subject.name}</h1>
                            <p className="mt-2 max-w-3xl text-sm font-semibold text-[#6B7280]">{data.subject.description}</p>
                        </div>
                        <div className="rounded-3xl bg-[#F8F7FF] p-4 text-center">
                            <p className="text-3xl font-black text-[#5B6CF9]">{data.progress_percent}%</p>
                            <p className="text-xs font-black uppercase text-[#6B7280]">Progression</p>
                        </div>
                    </div>
                </section>

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <main className="space-y-6">
                        <SessionCard title="Session actuelle" session={current} />

                        {current?.video?.embed_url ? (
                            <div className="overflow-hidden rounded-[2rem] border border-[#E5E3FF] bg-white shadow-dashboard-sm">
                                <div className="relative" style={{ paddingBottom: '56.25%' }}>
                                    <iframe
                                        src={current.video.embed_url}
                                        title={current.video.title ?? current.title}
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                        allowFullScreen
                                        className="absolute inset-0 h-full w-full"
                                        style={{ border: 0 }}
                                    />
                                </div>
                            </div>
                        ) : (
                            <div className="rounded-[2rem] border border-dashed border-[#E5E3FF] bg-white p-8 text-center text-sm font-bold text-[#6B7280]">
                                Vidéo en cours de préparation pour cette session.
                            </div>
                        )}

                        <div className="grid gap-4 md:grid-cols-2">
                            <Link href="/homework" className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm transition hover:border-[#5B6CF9]">
                                <Bot className="text-[#5B6CF9]" />
                                <h3 className="mt-3 font-black text-[#1E1B4B]">AI Tutor</h3>
                                <p className="mt-1 text-sm font-semibold text-[#6B7280]">Continue avec le chapitre et la session en mémoire.</p>
                            </Link>
                            <Link href={current ? `/courses/planner-lessons/${current.lesson_id}` : '/planner'} className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm transition hover:border-[#5B6CF9]">
                                <PlayCircle className="text-[#5B6CF9]" />
                                <h3 className="mt-3 font-black text-[#1E1B4B]">Watch lesson video</h3>
                                <p className="mt-1 text-sm font-semibold text-[#6B7280]">Open the exact session player.</p>
                            </Link>
                        </div>

                        <div className="rounded-[2rem] border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm">
                            <h2 className="flex items-center gap-2 text-xl font-black text-[#1E1B4B]"><BookOpen size={20} /> Courses & Exercises</h2>
                            <div className="mt-4 grid gap-3 md:grid-cols-2">
                                {data.courses.map((course) => (
                                    <Link key={course.id} href={`/courses/${course.id}`} className="rounded-2xl bg-[#F8F7FF] p-4 transition hover:bg-[#EEF2FF]">
                                        <p className="font-black text-[#1E1B4B]">{course.title}</p>
                                        <p className="mt-1 text-xs font-semibold text-[#6B7280]">{course.exercises?.length ?? 0} exercices · {course.progress_percent}%</p>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </main>

                    <aside className="space-y-5">
                        <SessionCard title="Session suivante" session={data.next_session} />

                        <div className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm">
                            <h3 className="flex items-center gap-2 font-black text-[#1E1B4B]"><CheckCircle2 size={18} /> Sessions précédentes</h3>
                            <div className="mt-3 space-y-2">
                                {data.previous_sessions.length === 0 && <p className="text-sm font-semibold text-[#6B7280]">Aucune session terminée.</p>}
                                {data.previous_sessions.map((session) => (
                                    <div key={session.id} className="rounded-2xl bg-[#F8F7FF] p-3">
                                        <p className="text-sm font-black text-[#1E1B4B]">{session.title}</p>
                                        <p className="text-xs font-semibold text-[#6B7280]">Session {session.session_number}</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm">
                            <h3 className="flex items-center gap-2 font-black text-[#1E1B4B]"><Trophy size={18} /> Quiz</h3>
                            <div className="mt-3 space-y-2">
                                {data.quiz_attempts.length === 0 && <p className="text-sm font-semibold text-[#6B7280]">Pas encore de quiz.</p>}
                                {data.quiz_attempts.map((attempt) => (
                                    <div key={attempt.id} className="rounded-2xl bg-[#F8F7FF] p-3">
                                        <p className="text-sm font-black text-[#1E1B4B]">{attempt.lesson_title}</p>
                                        <p className="text-xs font-semibold text-[#6B7280]">{attempt.score_percentage}% · +{attempt.points_earned} pts</p>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {data.tutor_progress && (
                            <div className="rounded-3xl border border-[#E5E3FF] bg-white p-5 shadow-dashboard-sm">
                                <h3 className="flex items-center gap-2 font-black text-[#1E1B4B]"><FileQuestion size={18} /> AI Memory</h3>
                                <p className="mt-2 text-sm font-semibold text-[#6B7280]">{data.tutor_progress.chapter ?? 'Chapitre à choisir'} · Session {data.tutor_progress.current_session ?? '?'}</p>
                                {data.tutor_progress.last_interaction_at && <p className="mt-2 flex items-center gap-1 text-xs font-bold text-[#9CA3AF]"><Clock size={13} /> {new Date(data.tutor_progress.last_interaction_at).toLocaleDateString()}</p>}
                            </div>
                        )}
                    </aside>
                </div>
            </div>
        </AppLayout>
    );
}
