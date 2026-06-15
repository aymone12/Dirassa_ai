import { Head, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowLeft, Download, RotateCcw } from 'lucide-react';
import { Bar, BarChart, CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Card from '@/Components/common/Card';

function statusBadge(answer) {
    if (answer.flagged_for_review) return 'bg-[#FEF3C7] text-[#B45309]';
    if ((answer.answer_text ?? '').trim().length > 0) return 'bg-[#D1FAE5] text-[#047857]';
    return 'bg-[#FEE2E2] text-[#B91C1C]';
}

function answerStatus(answer) {
    if (answer.flagged_for_review) return 'À corriger';
    return (answer.answer_text ?? '').trim().length > 0 ? 'Répondu' : 'Non répondu';
}

function statusLabel(status) {
    return {
        in_progress: 'En cours',
        submitted: 'Soumis',
        graded: 'Corrigé',
    }[status] ?? status;
}

export default function Results({ attempt, history = [] }) {
    const [showHistory, setShowHistory] = useState(true);
    const answers = attempt.exam_answers ?? attempt.examAnswers ?? [];
    const answeredCount = answers.filter((answer) => (answer.answer_text ?? '').trim().length > 0).length;
    const timeData = useMemo(() => [1, 2, 3].map((part) => ({
        name: `Partie ${part}`,
        minutes: Math.round(answers
            .filter((answer) => Number(answer.part_number) === part)
            .reduce((total, answer) => total + Number(answer.time_spent_seconds ?? 0), 0) / 60),
        fill: part === 1 ? '#5B6CF9' : part === 2 ? '#8B5CF6' : '#14B8A6',
    })), [answers]);
    const historyData = history.map((item) => ({
        tentative: `#${item.attempt_number}`,
        score: Number(item.score_on20 ?? 0),
    }));

    return (
        <AppLayout title="Résultats BAC">
            <Head title="Résultats simulateur BAC — Dirassa AI" />

            <motion.div initial={{ opacity: 0, y: 18 }} animate={{ opacity: 1, y: 0 }} className="space-y-6">
                <section className="overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] p-6 text-white shadow-dashboard-md">
                    <div className="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                        <div>
                            <p className="text-sm font-black uppercase tracking-[0.22em] text-white/75">Examen terminé !</p>
                            <h1 className="mt-3 text-3xl font-black">{attempt.exam?.title}</h1>
                            <p className="mt-2 text-sm font-semibold text-white/80">
                                {attempt.exam?.year} · Session {attempt.exam?.session === 'normale' ? 'Normale' : 'Rattrapage'}
                            </p>
                            <p className="mt-4 text-sm font-bold">Durée: {attempt.duration_formatted} · Tentative #{attempt.attempt_number}</p>
                        </div>
                        <div className="rounded-3xl bg-white/15 p-5 text-right backdrop-blur">
                            <p className="text-sm font-black text-white/75">Score</p>
                            <p className="mt-1 text-4xl font-black">{attempt.needs_review ? 'En attente de correction' : `${attempt.score_on20 ?? 0}/20`}</p>
                        </div>
                    </div>
                </section>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {[
                        ['Questions répondues', `${answeredCount}/${answers.length}`],
                        ['Temps total', attempt.duration_formatted],
                        ['Score automatique', `${attempt.auto_score ?? 0}/20`],
                        ['Statut', statusLabel(attempt.status)],
                    ].map(([label, value]) => (
                        <Card key={label} animated={false}>
                            <p className="text-sm font-bold text-[#6B7280]">{label}</p>
                            <p className="mt-2 text-2xl font-black text-[#1E1B4B]">{value}</p>
                        </Card>
                    ))}
                </div>

                {attempt.needs_review && (
                    <div className="rounded-3xl border border-[#FDE68A] bg-[#FFFBEB] p-5 text-sm font-bold leading-6 text-[#B45309]">
                        📝 Cet examen contient des questions ouvertes qui nécessitent une correction manuelle. Partagez votre feuille avec votre professeur.
                    </div>
                )}

                <Card animated={false}>
                    <h2 className="text-lg font-black text-[#1E1B4B]">Répartition du temps</h2>
                    <div className="mt-4 h-64">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={timeData} layout="vertical" margin={{ left: 20, right: 20 }}>
                                <CartesianGrid stroke="#E5E3FF" horizontal={false} />
                                <XAxis type="number" unit=" min" stroke="#6B7280" />
                                <YAxis type="category" dataKey="name" stroke="#6B7280" />
                                <Tooltip />
                                <Bar dataKey="minutes" radius={[0, 12, 12, 0]} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>

                <Card animated={false}>
                    <h2 className="text-lg font-black text-[#1E1B4B]">Correction des réponses</h2>
                    <div className="safe-scroll-x mt-4">
                        <table className="w-full min-w-[58rem] text-sm">
                            <thead>
                                <tr className="text-left text-[#6B7280]">
                                    <th className="py-2">Partie</th>
                                    <th className="py-2">Question</th>
                                    <th className="py-2">Votre réponse</th>
                                    <th className="py-2">Pts</th>
                                    <th className="py-2">Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                {answers.map((answer) => (
                                    <tr key={answer.id} className="border-t border-[#E5E3FF]">
                                        <td className="py-3 font-bold text-[#1E1B4B]">Partie {answer.part_number}</td>
                                        <td className="py-3 text-[#6B7280]">{answer.flagged_for_review ? '🚩 ' : ''}{answer.question_label}</td>
                                        <td className="max-w-sm truncate py-3 text-[#6B7280]">{answer.answer_text || 'Aucune réponse'}</td>
                                        <td className="py-3 font-bold text-[#1E1B4B]">{answer.points_awarded ?? 0}/{answer.max_points ?? '-'}</td>
                                        <td className="py-3"><span className={`rounded-full px-3 py-1 text-xs font-black ${statusBadge(answer)}`}>{answerStatus(answer)}</span></td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                {history.length > 1 && (
                    <Card animated={false}>
                        <button type="button" onClick={() => setShowHistory((value) => !value)} className="flex w-full items-center justify-between text-left">
                            <h2 className="text-lg font-black text-[#1E1B4B]">Historique des tentatives</h2>
                            <span className="text-sm font-black text-[#5B6CF9]">{showHistory ? 'Masquer' : 'Afficher'}</span>
                        </button>
                        {showHistory && (
                            <div className="mt-4 h-56">
                                <ResponsiveContainer width="100%" height="100%">
                                    <LineChart data={historyData}>
                                        <CartesianGrid stroke="#E5E3FF" />
                                        <XAxis dataKey="tentative" stroke="#6B7280" />
                                        <YAxis domain={[0, 20]} stroke="#6B7280" />
                                        <Tooltip />
                                        <Line type="monotone" dataKey="score" stroke="#5B6CF9" strokeWidth={3} dot={{ r: 5, fill: '#8B5CF6' }} />
                                    </LineChart>
                                </ResponsiveContainer>
                            </div>
                        )}
                    </Card>
                )}

                <div className="flex flex-wrap gap-3">
                    <Button onClick={() => window.open(`/simulateur/rapport/${attempt.id}`, '_blank')}>
                        <Download size={16} /> Télécharger le rapport PDF
                    </Button>
                    <button type="button" onClick={() => router.post('/simulateur/start', { exam_id: attempt.exam?.id })} className="inline-flex items-center gap-2 rounded-xl border border-[#E5E3FF] bg-white px-4 py-2 text-sm font-black text-[#1E1B4B]">
                        <RotateCcw size={16} /> Retenter cet examen
                    </button>
                    <button type="button" onClick={() => router.visit('/simulateur')} className="inline-flex items-center gap-2 rounded-xl bg-[#F8F7FF] px-4 py-2 text-sm font-black text-[#5B6CF9]">
                        <ArrowLeft size={16} /> Retour aux examens
                    </button>
                </div>
            </motion.div>
        </AppLayout>
    );
}
