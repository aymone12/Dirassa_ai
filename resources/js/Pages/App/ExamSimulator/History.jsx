import { Head, router } from '@inertiajs/react';
import AppLayout from '@/Components/Layout/AppLayout';
import Card from '@/Components/common/Card';

export default function History({ attempts = {} }) {
    return (
        <AppLayout title="Historique simulateur">
            <Head title="Historique simulateur BAC — Dirassa AI" />

            <div className="space-y-6">
                <div>
                    <p className="text-sm font-bold uppercase tracking-[0.24em] text-[#5B6CF9]">Progression</p>
                    <h1 className="mt-2 text-3xl font-black text-[#1E1B4B]">Historique du simulateur BAC</h1>
                </div>

                {Object.entries(attempts).map(([examTitle, examAttempts]) => (
                    <Card key={examTitle} animated={false}>
                        <h2 className="text-lg font-black text-[#1E1B4B]">{examTitle}</h2>
                        <div className="mt-4 space-y-3">
                            {examAttempts.map((attempt) => (
                                <button
                                    key={attempt.id}
                                    type="button"
                                    onClick={() => router.visit(`/simulateur/resultats/${attempt.id}`)}
                                    className="flex w-full flex-col justify-between gap-2 rounded-2xl bg-[#F8F7FF] p-4 text-left sm:flex-row sm:items-center"
                                >
                                    <span className="font-bold text-[#1E1B4B]">Tentative #{attempt.attempt_number}</span>
                                    <span className="text-sm text-[#6B7280]">{attempt.score_on20 ?? 'En revue'} / 20 · {attempt.duration_formatted}</span>
                                </button>
                            ))}
                        </div>
                    </Card>
                ))}
            </div>
        </AppLayout>
    );
}
