// resources/js/Pages/App/ExamResults.jsx - BAC simulator attempt results.

import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { Download, RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import AttemptHistoryChart from '@/Components/ExamSimulator/AttemptHistoryChart';
import Button from '@/Components/common/Button';
import Card from '@/Components/common/Card';
import Toast from '@/Components/common/Toast';
import { formatScore, getScoreStatus } from '@/utils/scoreLabel';

function formatDuration(seconds) {
    return new Date(Math.max(0, seconds || 0) * 1000).toISOString().substring(11, 19);
}

export default function ExamResults() {
    const { mockExamId, attemptId } = usePage().props;
    const [result, setResult] = useState(null);
    const [history, setHistory] = useState([]);
    const [toast, setToast] = useState(null);
    const [loadingReplay, setLoadingReplay] = useState(false);

    useEffect(() => {
        const load = async () => {
            try {
                const [attemptResponse, historyResponse] = await Promise.all([
                    axios.get(`/api/exam-attempts/${attemptId}`),
                    axios.get('/api/exam-attempts/history'),
                ]);
                setResult(attemptResponse.data.data);
                setHistory(historyResponse.data.data.filter((item) => item.exam_title === attemptResponse.data.data.exam.title).reverse());
            } catch (error) {
                setToast({ type: 'error', title: 'Erreur', message: 'Impossible de charger les résultats.' });
            }
        };

        load();
    }, [attemptId]);

    const replay = async () => {
        setLoadingReplay(true);
        try {
            const response = await axios.post(`/api/exam-attempts/${attemptId}/replay`);
            router.visit(`/exam-simulator/${mockExamId}`);
            return response;
        } catch (error) {
            setToast({ type: 'error', title: 'Erreur', message: 'Impossible de créer une nouvelle tentative.' });
            setLoadingReplay(false);
        }
    };

    const score = result?.attempt?.score_out_of_20 ?? 0;
    const scoreStatus = getScoreStatus(score, 20);

    return (
        <AppLayout title="Résultats BAC">
            <Head title="Résultats simulateur BAC — Dirassa AI" />

            <div className="mx-auto max-w-6xl space-y-6">
                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                <Card>
                    <div className="flex flex-wrap items-center justify-between gap-5">
                        <div>
                            <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">Rapport de tentative</p>
                            <h1 className="mt-2 text-3xl font-black text-[#1E1B4B]">{result?.exam?.title ?? 'Chargement...'}</h1>
                            <p className="mt-2 text-sm text-[#6B7280]">
                                Tentative #{result?.attempt?.attempt_number ?? '-'} · Temps: {formatDuration(result?.attempt?.time_spent_seconds)}
                            </p>
                        </div>
                        <div className="text-right">
                            <p className="text-4xl font-black text-[#5B6CF9]">{formatScore(score, 20)}</p>
                            <span className={`mt-2 inline-flex rounded-full px-3 py-1 text-xs font-black ${scoreStatus.tone === 'success' ? 'bg-[#D1FAE5] text-[#047857]' : scoreStatus.tone === 'warning' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#FEE2E2] text-[#B91C1C]'}`}>
                                {scoreStatus.label}
                            </span>
                        </div>
                    </div>
                </Card>

                {result?.attempt?.manual_score_pending && (
                    <Toast type="warning" title="Revue manuelle en attente" message="Certaines questions ouvertes nécessitent une correction humaine. Le score final peut évoluer." />
                )}

                <div className="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,22.5rem)]">
                    <Card>
                        <h2 className="mb-5 text-xl font-black text-[#1E1B4B]">Compétences évaluées</h2>
                        <div className="space-y-4">
                            {(result?.competencies ?? []).map((competency) => (
                                <div key={competency.competency} className="rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] p-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="font-bold capitalize text-[#1E1B4B]">{competency.competency}</p>
                                        <p className="text-sm font-black text-[#5B6CF9]">
                                            {competency.score} / {competency.max_score}
                                        </p>
                                    </div>
                                    <p className="mt-2 text-sm text-[#6B7280]">
                                        Moyenne nationale: {competency.national_avg_score ?? 'N/A'} · Temps: {formatDuration(competency.time_spent_seconds)}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </Card>

                    <div className="space-y-4">
                        <Button className="w-full" onClick={() => window.open(result?.attempt?.report_url, '_blank')}>
                            <Download size={16} /> Télécharger le PDF
                        </Button>
                        <Button variant="ghost" loading={loadingReplay} className="w-full" onClick={replay}>
                            <RotateCcw size={16} /> Rejouer l’examen
                        </Button>
                        <AttemptHistoryChart history={history} />
                    </div>
                </div>

                <Card>
                    <h2 className="mb-5 text-xl font-black text-[#1E1B4B]">Détail par question</h2>
                    <div className="safe-scroll-x">
                        <table className="min-w-[42rem] w-full text-left text-sm">
                            <thead className="text-xs uppercase text-[#6B7280]">
                                <tr>
                                    <th className="pb-3">Question</th>
                                    <th className="pb-3">Compétence</th>
                                    <th className="pb-3">Score</th>
                                    <th className="pb-3">Temps</th>
                                    <th className="pb-3">Correction</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E5E3FF]">
                                {(result?.answers ?? []).map((answer) => (
                                    <tr key={answer.id}>
                                        <td className="py-3 font-bold text-[#1E1B4B]">{answer.question_number}</td>
                                        <td className="py-3 capitalize text-[#6B7280]">{answer.competency}</td>
                                        <td className="py-3 font-bold text-[#5B6CF9]">{answer.points_awarded} / {answer.points}</td>
                                        <td className="py-3 text-[#6B7280]">{formatDuration(answer.time_spent_seconds)}</td>
                                        <td className="py-3">{answer.needs_manual_review ? 'Manuelle' : 'Automatique'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
