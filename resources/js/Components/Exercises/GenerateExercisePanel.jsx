import { useState, useEffect } from 'react';
import { ChevronDown, Sparkles, Loader2, FileText } from 'lucide-react';
import axios from 'axios';
import DocumentUploader from './DocumentUploader';

const DIFFICULTIES = [
    { value: 'facile',   label: 'Facile' },
    { value: 'moyen',    label: 'Moyen' },
    { value: 'difficile', label: 'Difficile' },
];

const SESSIONS = [
    { value: 'normale',    label: 'Session normale' },
    { value: 'rattrapage', label: 'Rattrapage' },
];

function isSvtSubject(subject) {
    if (!subject) return false;
    return subject.name?.toLowerCase().includes('svt') ?? false;
}

export default function GenerateExercisePanel({ courseId, courseName, subject, lessonContext = null, onGenerated }) {
    const [open, setOpen]             = useState(false);
    const [documents, setDocuments]   = useState([]);
    const [type, setType]             = useState('quiz');
    const [difficulty, setDifficulty] = useState('moyen');
    const [count, setCount]           = useState(5);
    const [generating, setGenerating] = useState(false);
    const [error, setError]           = useState(null);

    // SVT-specific state
    const svt                           = isSvtSubject(subject);
    const [source, setSource]           = useState(svt ? 'svt_exams' : 'course_documents');
    const [session, setSession]         = useState(null);

    // Reset source when subject changes
    useEffect(() => {
        setSource(svt ? 'svt_exams' : 'course_documents');
    }, [svt]);

    useEffect(() => {
        if (!open || source !== 'course_documents') return;
        axios.get('/api/documents', { params: { course_id: courseId } })
            .then((r) => setDocuments(r.data.data ?? []))
            .catch(() => {});
    }, [open, courseId, source]);

    const handleGenerate = async () => {
        setError(null);
        setGenerating(true);
        try {
            const payload = {
                course_id: courseId,
                type,
                difficulty,
                count,
                source,
                lesson_id: lessonContext?.lessonId ?? undefined,
                planner_event_id: lessonContext?.plannerEventId ?? undefined,
                lesson_title: lessonContext?.lessonTitle ?? courseName,
                chapter: lessonContext?.chapter ?? undefined,
                video_title: lessonContext?.videoTitle ?? undefined,
            };
            if (svt && source === 'svt_exams' && session) {
                payload.session = session;
            }
            const res = await axios.post('/api/exercises/generate', payload);
            onGenerated?.(res.data.data ?? []);
            setOpen(false);
        } catch (err) {
            setError(err.response?.data?.message ?? "Erreur lors de la génération. Réessaie.");
        } finally {
            setGenerating(false);
        }
    };

    return (
        <div className="rounded-[2rem] border border-[#E5EDF7] bg-white shadow-dashboard-sm">
            <button
                onClick={() => setOpen(!open)}
                className="flex w-full items-center justify-between px-5 py-4 text-left"
            >
                <div className="flex items-center gap-2 text-[#2D8FFF]">
                    <Sparkles size={16} strokeWidth={1.5} />
                    <span className="text-sm font-semibold">Générer des exercices personnalisés</span>
                    {svt && (
                        <span className="rounded-full bg-[#EAF4FF] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#2D8FFF]">
                            SVT
                        </span>
                    )}
                </div>
                <ChevronDown
                    size={16}
                    className={`text-[#6B7280] transition-transform duration-200 ${open ? 'rotate-180' : ''}`}
                />
            </button>

            {open && (
                <div className="space-y-5 border-t border-[#E5EDF7] px-5 pb-5 pt-4">

                    {/* SVT: source selector */}
                    {svt && (
                        <div>
                            <p className="mb-2 text-xs font-bold uppercase tracking-wide text-[#6B7280]">
                                Source des exercices
                            </p>
                            <div className="flex gap-2">
                                {[
                                    { value: 'svt_exams',        label: 'Examens nationaux SVT', icon: <FileText size={12} /> },
                                    { value: 'course_documents', label: 'Mes documents',          icon: null },
                                ].map((s) => (
                                    <button
                                        key={s.value}
                                        onClick={() => setSource(s.value)}
                                        className={`flex flex-1 items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-semibold transition-colors ${
                                            source === s.value
                                                ? 'border border-[#B8DCFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                : 'border border-[#E5EDF7] bg-[#F7FAFF] text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#10131A]'
                                        }`}
                                    >
                                        {s.icon}
                                        {s.label}
                                    </button>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* SVT: session selector (only when using exam source) */}
                    {svt && source === 'svt_exams' && (
                        <div>
                            <p className="mb-2 text-xs font-bold uppercase tracking-wide text-[#6B7280]">
                                Session cible
                            </p>
                            <div className="flex gap-2">
                                <button
                                    onClick={() => setSession(null)}
                                    className={`flex-1 rounded-lg py-1.5 text-xs font-semibold transition-colors ${
                                        session === null
                                            ? 'border border-[#B8DCFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                            : 'border border-[#E5EDF7] bg-[#F7FAFF] text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#10131A]'
                                    }`}
                                >
                                    Toutes
                                </button>
                                {SESSIONS.map((s) => (
                                    <button
                                        key={s.value}
                                        onClick={() => setSession(s.value)}
                                        className={`flex-1 rounded-lg py-1.5 text-xs font-semibold transition-colors ${
                                            session === s.value
                                                ? 'border border-[#B8DCFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                : 'border border-[#E5EDF7] bg-[#F7FAFF] text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#10131A]'
                                        }`}
                                    >
                                        {s.label}
                                    </button>
                                ))}
                            </div>
                            {session === 'rattrapage' && (
                                <p className="mt-1.5 text-[11px] font-semibold text-[#2D8FFF]">
                                    Mode rattrapage : les exercices mettent l'accent sur la méthode à suivre pour réussir l'examen de rattrapage.
                                </p>
                            )}
                        </div>
                    )}

                    {/* Course documents (shown when source is course_documents) */}
                    {source === 'course_documents' && (
                        <div>
                            <p className="mb-2 text-xs font-bold uppercase tracking-wide text-[#6B7280]">
                                Tes documents pour ce cours
                            </p>
                            <DocumentUploader
                                courseId={courseId}
                                documents={documents}
                                onUploaded={(doc) => setDocuments((d) => [doc, ...d])}
                                onDeleted={(id) => setDocuments((d) => d.filter((x) => x.id !== id))}
                            />
                        </div>
                    )}

                    {/* Options row */}
                    <div className="grid grid-cols-3 gap-3">
                        {/* Type */}
                        <div>
                            <p className="mb-1.5 text-xs font-bold uppercase tracking-wide text-[#6B7280]">Type</p>
                            <div className="flex gap-2">
                                {[{ value: 'quiz', label: 'QCM' }, { value: 'problem', label: 'Problème' }].map((t) => (
                                    <button
                                        key={t.value}
                                        onClick={() => setType(t.value)}
                                        className={`flex-1 rounded-lg py-1.5 text-xs font-semibold transition-colors ${
                                            type === t.value
                                                ? 'border border-[#B8DCFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                : 'border border-[#E5EDF7] bg-[#F7FAFF] text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#10131A]'
                                        }`}
                                    >
                                        {t.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Difficulty */}
                        <div>
                            <p className="mb-1.5 text-xs font-bold uppercase tracking-wide text-[#6B7280]">Difficulté</p>
                            <div className="flex gap-1">
                                {DIFFICULTIES.map((d) => (
                                    <button
                                        key={d.value}
                                        onClick={() => setDifficulty(d.value)}
                                        className={`flex-1 rounded-lg py-1.5 text-xs font-semibold transition-colors ${
                                            difficulty === d.value
                                                ? 'border border-[#B8DCFF] bg-[#EAF4FF] text-[#2D8FFF]'
                                                : 'border border-[#E5EDF7] bg-[#F7FAFF] text-[#6B7280] hover:border-[#B8DCFF] hover:text-[#10131A]'
                                        }`}
                                    >
                                        {d.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Count */}
                        <div>
                            <p className="mb-1.5 text-xs font-bold uppercase tracking-wide text-[#6B7280]">Nombre</p>
                            <input
                                type="number"
                                min={1}
                                max={10}
                                value={count}
                                onChange={(e) => setCount(Math.min(10, Math.max(1, Number(e.target.value))))}
                                className="w-full rounded-lg border border-[#E5EDF7] bg-[#F7FAFF] px-3 py-1.5 text-sm font-semibold text-[#10131A] focus:border-[#2D8FFF] focus:outline-none"
                            />
                        </div>
                    </div>

                    {error && <p className="text-xs text-[#EF4444]">{error}</p>}

                    <button
                        onClick={handleGenerate}
                        disabled={generating}
                        className="flex w-full items-center justify-center gap-2 rounded-xl bg-[#2D8FFF] py-3 text-sm font-black text-white transition hover:brightness-110 disabled:opacity-60"
                    >
                        {generating ? (
                            <>
                                <Loader2 size={14} className="animate-spin" />
                                L'IA prépare tes exercices...
                            </>
                        ) : (
                            <>
                                <Sparkles size={14} />
                                Générer avec l'IA
                            </>
                        )}
                    </button>

                    {generating && (
                        <p className="text-center text-xs font-semibold text-[#6B7280]">
                            {source === 'svt_exams'
                                ? 'Génération basée sur les examens nationaux SVT — ~15 secondes'
                                : 'Génération basée sur tes documents et le contenu du cours — ~15 secondes'}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}
