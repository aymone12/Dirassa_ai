// resources/js/Components/Exercises/AntiCheatGuard.jsx - Exercise anti-cheat guard and timer hook.

import { useCallback, useEffect, useRef, useState } from 'react';
import { AlertTriangle, Maximize2, ShieldAlert } from 'lucide-react';
import Button from '@/Components/common/Button';
import Modal from '@/Components/common/Modal';
import { getDifficultyMeta, normalizeDifficulty } from '@/utils/difficultyLabel';

const timerByDifficulty = {
    facile: 180,
    moyen: 300,
    difficile: 480,
    avance: 480,
};

function getInitialTime(difficulty) {
    return timerByDifficulty[normalizeDifficulty(difficulty)] ?? timerByDifficulty.moyen;
}

export function useAntiCheat({ difficulty = 'moyen', onAutoSubmit } = {}) {
    const [violations, setViolations] = useState(0);
    const [timeLeft, setTimeLeft] = useState(() => getInitialTime(difficulty));
    const [isSubmitted, setIsSubmitted] = useState(false);
    const [showWarningModal, setShowWarningModal] = useState(false);
    const submittedRef = useRef(false);
    const lastViolationAtRef = useRef(0);

    const autoSubmit = useCallback((reason = 'Violation détectée') => {
        if (submittedRef.current) return;

        submittedRef.current = true;
        setIsSubmitted(true);
        setShowWarningModal(false);
        onAutoSubmit?.({ reason });
    }, [onAutoSubmit]);

    const recordViolation = useCallback((reason) => {
        if (submittedRef.current) return;

        const now = Date.now();

        if (now - lastViolationAtRef.current < 700) return;

        lastViolationAtRef.current = now;

        setViolations((current) => {
            const next = current + 1;

            if (next >= 2) {
                autoSubmit(reason);
            } else {
                setShowWarningModal(true);
            }

            return next;
        });
    }, [autoSubmit]);

    useEffect(() => {
        setTimeLeft(getInitialTime(difficulty));
    }, [difficulty]);

    useEffect(() => {
        if (submittedRef.current) return undefined;

        const interval = window.setInterval(() => {
            setTimeLeft((current) => {
                if (current <= 1) {
                    autoSubmit('Temps écoulé');
                    return 0;
                }

                return current - 1;
            });
        }, 1000);

        return () => window.clearInterval(interval);
    }, [autoSubmit]);

    useEffect(() => {
        const handleVisibilityChange = () => {
            if (document.hidden) {
                recordViolation('Changement d’onglet détecté');
            }
        };

        const handleBlur = () => {
            recordViolation('Sortie de la fenêtre détectée');
        };

        const blockClipboard = (event) => {
            event.preventDefault();
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);
        window.addEventListener('blur', handleBlur);
        document.addEventListener('copy', blockClipboard);
        document.addEventListener('paste', blockClipboard);

        return () => {
            document.removeEventListener('visibilitychange', handleVisibilityChange);
            window.removeEventListener('blur', handleBlur);
            document.removeEventListener('copy', blockClipboard);
            document.removeEventListener('paste', blockClipboard);
        };
    }, [recordViolation]);

    return {
        violations,
        timeLeft,
        isSubmitted,
        showWarningModal,
        dismissWarning: () => setShowWarningModal(false),
    };
}

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainingSeconds = seconds % 60;

    return `${minutes}:${String(remainingSeconds).padStart(2, '0')}`;
}

export default function AntiCheatGuard({ difficulty = 'moyen', onAutoSubmit, children }) {
    const [showFullscreenToast, setShowFullscreenToast] = useState(true);
    const [fullscreenError, setFullscreenError] = useState('');
    const difficultyMeta = getDifficultyMeta(difficulty);
    const antiCheat = useAntiCheat({ difficulty, onAutoSubmit });

    useEffect(() => {
        const timeout = window.setTimeout(() => setShowFullscreenToast(false), 7000);

        return () => window.clearTimeout(timeout);
    }, []);

    const requestFullscreen = async () => {
        try {
            await document.documentElement.requestFullscreen?.();
            setShowFullscreenToast(false);
            setFullscreenError('');
        } catch (error) {
            setFullscreenError('Impossible d’activer le plein écran depuis ce navigateur.');
        }
    };

    return (
        <>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E5E3FF] bg-white p-4 shadow-dashboard-sm">
                <div className="flex items-center gap-3">
                    <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F1F0FF] text-[#5B6CF9]">
                        <ShieldAlert size={20} />
                    </div>
                    <div>
                        <p className="font-bold text-[#1E1B4B]">Mode examen sécurisé</p>
                        <p className="text-sm text-[#6B7280]">Difficulté {difficultyMeta.label} · copie/collage bloqué</p>
                    </div>
                </div>
                <div className="flex items-center gap-3">
                    <span className="rounded-full bg-[#F8F7FF] px-3 py-1 text-sm font-bold text-[#1E1B4B]">
                        ⏱ {formatTime(antiCheat.timeLeft)}
                    </span>
                    <span className="rounded-full bg-[#FEF3C7] px-3 py-1 text-sm font-bold text-[#B45309]">
                        Violations: {antiCheat.violations}/2
                    </span>
                </div>
            </div>

            {children}

            {showFullscreenToast && !antiCheat.isSubmitted && (
                <div className="fixed bottom-5 right-5 z-40 max-w-sm rounded-2xl border border-[#E5E3FF] bg-white p-4 shadow-dashboard-md">
                    <div className="flex gap-3">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EDE9FE] text-[#5B6CF9]">
                            <Maximize2 size={18} />
                        </div>
                        <div>
                            <p className="font-bold text-[#1E1B4B]">Conseil examen</p>
                            <p className="mt-1 text-sm text-[#6B7280]">Active le plein écran pour rester concentré pendant l’exercice.</p>
                            <Button size="sm" className="mt-3" onClick={requestFullscreen}>
                                Activer le plein écran
                            </Button>
                            {fullscreenError && <p className="mt-2 text-xs font-semibold text-[#EF4444]">{fullscreenError}</p>}
                        </div>
                    </div>
                </div>
            )}

            <Modal
                open={antiCheat.showWarningModal}
                title="Attention: violation détectée"
                onClose={antiCheat.dismissWarning}
                footer={<Button onClick={antiCheat.dismissWarning}>Je continue l’exercice</Button>}
            >
                <div className="flex gap-4">
                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#FEF3C7] text-[#B45309]">
                        <AlertTriangle size={24} />
                    </div>
                    <div>
                        <p className="font-bold text-[#1E1B4B]">Première alerte de sécurité</p>
                        <p className="mt-2 text-sm leading-6 text-[#6B7280]">
                            Un changement de fenêtre ou d’onglet a été détecté. À la prochaine violation,
                            ta réponse sera envoyée automatiquement.
                        </p>
                    </div>
                </div>
            </Modal>
        </>
    );
}
