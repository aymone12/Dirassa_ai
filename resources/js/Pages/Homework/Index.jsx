import { Head, usePage } from '@inertiajs/react';
import axios from 'axios';
import { Brain, FileText, Loader2, Paperclip, Send, Sparkles, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import AppLayout from '../../Components/Layout/AppLayout';
import useI18n from '@/Hooks/useI18n';

const MATH_CHAPTERS = ['Limits and Continuity', 'Differentiation', 'Integral Calculus'];

function welcomeFor(subject) {
    return {
        role: 'assistant',
        content: `Welcome! Salam.\n\nI am ready to help you with ${subject.en} (${subject.name}). Send your question, exercise, or lesson problem directly and I will explain it step by step.`,
    };
}

function MessageBubble({ message }) {
    const isUser = message.role === 'user';

    return (
        <div className={`flex ${isUser ? 'justify-end' : 'justify-start'}`}>
            <div className={`max-w-[82%] rounded-3xl px-4 py-3 text-sm leading-relaxed shadow-sm ${isUser ? 'bg-[#5B6CF9] text-white' : 'border border-[#E5E3FF] bg-white text-[#1E1B4B]'}`}>
                {message.attachmentName && (
                    <div className={`mb-2 flex items-center gap-2 rounded-2xl px-3 py-2 text-xs font-bold ${isUser ? 'bg-white/15 text-white' : 'bg-[#F8F7FF] text-[#5B6CF9]'}`}>
                        <FileText size={14} />
                        <span className="truncate">{message.attachmentName}</span>
                    </div>
                )}
                <p className="whitespace-pre-wrap">{message.content}</p>
            </div>
        </div>
    );
}

export default function HomeworkIndex() {
    const { t } = useI18n();
    const { tutorProfile = {} } = usePage().props;
    const subjects = useMemo(() => tutorProfile.selected_subjects?.length ? tutorProfile.selected_subjects : [], [tutorProfile.selected_subjects]);
    const [activeSubject, setActiveSubject] = useState(subjects[0] ?? { en: 'Physics & Chemistry', name: 'الفيزياء والكيمياء', coeff: 7, icon: '⚗️' });
    const [progressMap, setProgressMap] = useState(tutorProfile.progress ?? {});
    const initialProgress = progressMap[activeSubject.en] ?? {};
    const [activeChapter, setActiveChapter] = useState(initialProgress.chapter ?? '');
    const [currentSession, setCurrentSession] = useState(initialProgress.current_session ?? '');
    const [messages, setMessages] = useState([welcomeFor(activeSubject)]);
    const [input, setInput] = useState('');
    const [attachment, setAttachment] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const switchSubject = (subject) => {
        const progress = progressMap[subject.en] ?? {};
        setActiveSubject(subject);
        setActiveChapter(progress.chapter ?? '');
        setCurrentSession(progress.current_session ?? '');
        setMessages([welcomeFor(subject)]);
        setInput('');
        setAttachment(null);
        setError(null);
    };

    const activeProgress = progressMap[activeSubject.en] ?? {};

    const sendMessage = async (event) => {
        event.preventDefault();
        const content = input.trim();

        if ((!content && !attachment) || loading) return;

        const studentContent = content || 'I attached an exercise file. Please help me understand how to solve it.';
        const nextMessages = [...messages, { role: 'user', content: studentContent, attachmentName: attachment?.name }];
        setMessages(nextMessages);
        setInput('');
        const fileToSend = attachment;
        setAttachment(null);
        setLoading(true);
        setError(null);

        try {
            const history = nextMessages
                .filter((message) => ['user', 'assistant'].includes(message.role))
                .slice(-8);
            const payload = new FormData();
            payload.append('message', studentContent);
            payload.append('subject_en', activeSubject.en);
            payload.append('student_year', tutorProfile.bac_year ?? '');
            payload.append('student_track', tutorProfile.bac_year === 1 ? 'regional' : (tutorProfile.track ?? 'sciences_physiques'));
            if (activeChapter) payload.append('chapter', activeChapter);
            if (currentSession) payload.append('current_session', currentSession);
            history.forEach((message, index) => {
                payload.append(`history[${index}][role]`, message.role);
                payload.append(`history[${index}][content]`, message.content);
            });
            if (fileToSend) payload.append('attachment', fileToSend);

            const response = await axios.post('/api/ai-tutor/messages', payload, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            const responseProgress = response.data.data?.progress;

            if (responseProgress) {
                setProgressMap((current) => ({
                    ...current,
                    [activeSubject.en]: responseProgress,
                }));
                setActiveChapter(responseProgress.chapter ?? activeChapter);
                setCurrentSession(responseProgress.current_session ?? currentSession);
            }

            setMessages((current) => [...current, {
                role: 'assistant',
                content: response.data.data?.message ?? 'Je suis là. Peux-tu reformuler ton blocage ?',
            }]);
        } catch (err) {
            const message = err.response?.data?.message ?? t('aiServiceError');
            setError(message);
            setMessages((current) => [...current, {
                role: 'assistant',
                content: err.response?.status === 422
                    ? message
                    : "Je n'arrive pas à répondre maintenant. Réessaie dans quelques instants.\n\nNOW YOU TRY:\n1. Garde ton raisonnement écrit.\n2. Renvoie la question quand le service revient.",
            }]);
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout title="AI Tutor">
            <Head title="AI Tutor — Dirassa AI" />

            <div className="min-h-[calc(100vh-8rem)] overflow-hidden rounded-[2rem] border border-[#E5E3FF] bg-white shadow-dashboard-md">
                <div className="grid min-h-[44rem] lg:grid-cols-[21rem_minmax(0,1fr)]">
                    <aside className="border-r border-[#E5E3FF] bg-[#F8F7FF] p-5">
                        <div className="rounded-3xl bg-gradient-to-br from-[#1E1B4B] to-[#5B6CF9] p-5 text-white">
                            <div className="flex items-center gap-3">
                                <div className="grid h-12 w-12 place-items-center rounded-2xl bg-white/15">
                                    <Brain size={24} />
                                </div>
                                <div>
                                    <p className="text-xs font-black uppercase tracking-[0.2em] text-white/70">BacAI</p>
                                    <h1 className="text-xl font-black">AI Tutor</h1>
                                </div>
                            </div>
                            <p className="mt-4 text-sm font-semibold text-white/75">
                                {tutorProfile.name ?? 'Étudiant'} · {tutorProfile.bac_year === 1 ? '1ère Bac' : '2ème Bac'}
                            </p>
                            <p className="mt-2 text-xs font-semibold text-white/60">
                                Lessons continue from your previous saved tutor turns when available.
                            </p>
                        </div>

                        <div className="mt-5">
                            <p className="text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">Matières</p>
                            <div className="mt-3 space-y-2">
                                {subjects.map((subject) => {
                                    const selected = activeSubject.en === subject.en;

                                    return (
                                        <button
                                            key={subject.en}
                                            type="button"
                                            onClick={() => switchSubject(subject)}
                                            className={`w-full rounded-2xl border p-3 text-left transition ${selected ? 'border-[#5B6CF9] bg-white shadow-dashboard-sm' : 'border-[#E5E3FF] bg-white/70 hover:border-[#C7D2FE]'}`}
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="min-w-0 font-black text-[#1E1B4B]">{subject.icon} {subject.en}</span>
                                                {subject.coeff && <span className="rounded-full bg-[#EDE9FE] px-2 py-0.5 text-xs font-black text-[#5B6CF9]">×{subject.coeff}</span>}
                                            </div>
                                            <p className="mt-1 text-xs font-semibold text-[#6B7280]">{subject.name}</p>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="mt-5 rounded-3xl border border-[#E5E3FF] bg-white p-4">
                            <p className="text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">Progression</p>
                            <div className="mt-3 space-y-2 text-sm font-semibold text-[#6B7280]">
                                <p><span className="font-black text-[#1E1B4B]">Chapitre:</span> {activeChapter || activeProgress.chapter || 'À choisir'}</p>
                                <p><span className="font-black text-[#1E1B4B]">Session:</span> {currentSession || activeProgress.current_session || 'À choisir'}</p>
                                {activeProgress.completed_sessions?.length > 0 && (
                                    <p><span className="font-black text-[#1E1B4B]">Terminées:</span> {activeProgress.completed_sessions.join(', ')}</p>
                                )}
                            </div>

                            {activeSubject.en === 'Mathematics' && (
                                <div className="mt-4 space-y-3">
                                    <div className="space-y-2">
                                        {MATH_CHAPTERS.map((chapter) => (
                                            <button
                                                key={chapter}
                                                type="button"
                                                onClick={() => setActiveChapter(chapter)}
                                                className={`w-full rounded-2xl px-3 py-2 text-left text-xs font-black transition ${activeChapter === chapter ? 'bg-[#5B6CF9] text-white' : 'bg-[#F8F7FF] text-[#1E1B4B]'}`}
                                            >
                                                {chapter}
                                            </button>
                                        ))}
                                    </div>
                                    <label className="block">
                                        <span className="text-xs font-black uppercase tracking-[0.14em] text-[#9CA3AF]">Session actuelle</span>
                                        <select
                                            value={currentSession}
                                            onChange={(event) => setCurrentSession(event.target.value)}
                                            className="mt-2 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 text-sm font-black text-[#1E1B4B] outline-none focus:border-[#5B6CF9]"
                                        >
                                            <option value="">À demander au tuteur</option>
                                            {[1, 2, 3, 4, 5].map((session) => (
                                                <option key={session} value={session}>Session {session}</option>
                                            ))}
                                        </select>
                                    </label>
                                </div>
                            )}

                            {activeProgress.last_summary && (
                                <p className="mt-4 line-clamp-4 rounded-2xl bg-[#F8F7FF] p-3 text-xs font-semibold leading-relaxed text-[#6B7280]">
                                    {activeProgress.last_summary}
                                </p>
                            )}
                        </div>
                    </aside>

                    <section className="flex min-w-0 flex-col bg-[#FBFAFF]">
                        <header className="border-b border-[#E5E3FF] bg-white px-5 py-4">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <p className="text-xs font-black uppercase tracking-[0.18em] text-[#5B6CF9]">Sujet actif</p>
                                    <h2 className="text-2xl font-black text-[#1E1B4B]">{activeSubject.icon} {activeSubject.en}</h2>
                                    <p className="text-sm font-semibold text-[#6B7280]">{activeSubject.name}</p>
                                    {(activeChapter || currentSession) && (
                                        <p className="mt-1 text-xs font-black text-[#5B6CF9]">
                                            {activeChapter || 'Chapitre à définir'}{currentSession ? ` · Session ${currentSession}` : ''}
                                        </p>
                                    )}
                                </div>
                                <div className="hidden rounded-2xl bg-[#EDE9FE] px-4 py-3 text-sm font-black text-[#5B6CF9] sm:flex sm:items-center sm:gap-2">
                                    <Sparkles size={16} />
                                    Socratic mode
                                </div>
                            </div>
                        </header>

                        <div className="safe-scroll flex-1 space-y-4 overflow-y-auto p-5">
                            {messages.map((message, index) => (
                                <MessageBubble key={`${message.role}-${index}`} message={message} />
                            ))}
                            {loading && (
                                <div className="flex justify-start">
                                    <div className="inline-flex items-center gap-2 rounded-3xl border border-[#E5E3FF] bg-white px-4 py-3 text-sm font-bold text-[#6B7280]">
                                        <Loader2 size={15} className="animate-spin" />
                                        Le tuteur réfléchit...
                                    </div>
                                </div>
                            )}
                        </div>

                        <form onSubmit={sendMessage} className="border-t border-[#E5E3FF] bg-white p-4">
                            {error && <p className="mb-2 text-xs font-bold text-[#EF4444]">{error}</p>}
                            {attachment && (
                                <div className="mb-2 flex items-center justify-between gap-3 rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 text-xs font-bold text-[#1E1B4B]">
                                    <span className="flex min-w-0 items-center gap-2">
                                        <FileText size={14} className="shrink-0 text-[#5B6CF9]" />
                                        <span className="truncate">{attachment.name}</span>
                                    </span>
                                    <button type="button" onClick={() => setAttachment(null)} className="rounded-full p-1 text-[#6B7280] transition hover:bg-white">
                                        <X size={14} />
                                    </button>
                                </div>
                            )}
                            <div className="flex items-end gap-3 rounded-3xl border border-[#E5E3FF] bg-[#F8F7FF] p-2 focus-within:border-[#5B6CF9]">
                                <label className="grid h-12 w-12 shrink-0 cursor-pointer place-items-center rounded-2xl border border-[#E5E3FF] bg-white text-[#5B6CF9] transition hover:border-[#5B6CF9]">
                                    <Paperclip size={18} />
                                    <input
                                        type="file"
                                        className="hidden"
                                        accept=".txt,.md,.csv,.pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                                        onChange={(event) => setAttachment(event.target.files?.[0] ?? null)}
                                    />
                                </label>
                                <textarea
                                    rows={2}
                                    value={input}
                                    onChange={(event) => setInput(event.target.value)}
                                    placeholder="Écris ton blocage ou joins ton exercice. Le tuteur explique la méthode, pas seulement la réponse..."
                                    className="min-h-12 flex-1 resize-none bg-transparent px-3 py-2 text-sm font-semibold text-[#1E1B4B] outline-none placeholder:text-[#9CA3AF]"
                                />
                                <button
                                    type="submit"
                                    disabled={loading || (!input.trim() && !attachment)}
                                    className="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#5B6CF9] text-white transition hover:brightness-110 disabled:opacity-50"
                                >
                                    {loading ? <Loader2 size={18} className="animate-spin" /> : <Send size={18} />}
                                </button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
