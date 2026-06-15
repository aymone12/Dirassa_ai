import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { CalendarClock, CheckCircle2, GraduationCap, MapPin, UserRound } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Button from '@/Components/common/Button';
import Toast from '@/Components/common/Toast';
import { BAC_TRACKS, SECOND_YEAR_TRACKS, subjectsForProfile } from '@/data/bacSubjects';

const steps = ['Profil', 'Année Bac', 'Filière', 'Rythme'];
const weekDays = [
    { value: 1, label: 'Lun' },
    { value: 2, label: 'Mar' },
    { value: 3, label: 'Mer' },
    { value: 4, label: 'Jeu' },
    { value: 5, label: 'Ven' },
    { value: 6, label: 'Sam' },
];

function addTimeMinutes(value, minutes) {
    const [hours = 20, mins = 0] = String(value || '20:00').split(':').map(Number);
    const date = new Date();
    date.setHours(hours, mins + minutes, 0, 0);

    return `${date.getHours().toString().padStart(2, '0')}:${date.getMinutes().toString().padStart(2, '0')}`;
}

export default function Onboarding() {
    const { onboarding = {} } = usePage().props;
    const [step, setStep] = useState(0);
    const [name, setName] = useState(onboarding.name ?? '');
    const [city, setCity] = useState(onboarding.city ?? '');
    const [bacYear, setBacYear] = useState(onboarding.bac_year ?? 2);
    const [track, setTrack] = useState(onboarding.track === 'regional' ? 'sciences_physiques' : (onboarding.track ?? 'sciences_physiques'));
    const [schoolStartTime, setSchoolStartTime] = useState(onboarding.school_start_time ?? '08:00');
    const [schoolEndTime, setSchoolEndTime] = useState(onboarding.school_end_time ?? '17:00');
    const [arrivalHomeTime, setArrivalHomeTime] = useState(onboarding.arrival_home_time ?? '20:00');
    const [schoolDays, setSchoolDays] = useState(onboarding.school_days ?? [1, 2, 3, 4, 5, 6]);
    const [targetGrade, setTargetGrade] = useState(onboarding.target_grade ?? 16);
    const [dailyStudyHours, setDailyStudyHours] = useState(onboarding.daily_study_hours ?? 2);
    const [preferredStudyStart, setPreferredStudyStart] = useState(onboarding.preferred_study_start ?? addTimeMinutes(onboarding.arrival_home_time ?? '20:00', 30));
    const [breakDurationMinutes, setBreakDurationMinutes] = useState(onboarding.break_duration_minutes ?? 30);
    const [loading, setLoading] = useState(false);
    const [toast, setToast] = useState(null);
    const selectedTrack = track;
    const selectedSubjects = useMemo(() => subjectsForProfile(bacYear, selectedTrack), [bacYear, selectedTrack]);

    useEffect(() => {
        if (onboarding.onboarding_complete) {
            router.visit('/dashboard');
        }
    }, [onboarding.onboarding_complete]);

    const next = () => {
        if (step === 0 && !name.trim()) {
            setToast({ type: 'error', title: 'Nom requis', message: 'Écris ton nom avant de continuer.' });
            return;
        }

        if (step === 0 && !city.trim()) {
            setToast({ type: 'error', title: 'Ville requise', message: 'Ajoute ta ville pour adapter le rythme et le classement.' });
            return;
        }

        setStep((current) => Math.min(3, current + 1));
    };

    const toggleSchoolDay = (value) => {
        setSchoolDays((current) => {
            if (current.includes(value)) {
                return current.filter((day) => day !== value);
            }

            return [...current, value].sort((left, right) => left - right);
        });
    };

    const submit = async () => {
        if (schoolDays.length === 0) {
            setToast({ type: 'error', title: 'Jours de cours requis', message: 'Sélectionne au moins un jour de cours.' });
            return;
        }

        setLoading(true);
        setToast(null);

        try {
            const response = await axios.post('/api/onboarding/profile', {
                name,
                bac_year: bacYear,
                track: selectedTrack,
                city,
                school_start_time: schoolStartTime,
                school_end_time: schoolEndTime,
                arrival_home_time: arrivalHomeTime,
                school_days: schoolDays,
                target_grade: targetGrade,
                daily_study_hours: dailyStudyHours,
                preferred_study_start: preferredStudyStart,
                break_duration_minutes: breakDurationMinutes,
            });

            router.visit(response.data.redirect ?? '/dashboard');
        } catch (error) {
            setToast({
                type: 'error',
                title: 'Erreur',
                message: error.response?.data?.message ?? 'Impossible d’enregistrer ton profil Bac.',
            });
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout title="Onboarding">
            <Head title="Onboarding — Dirassa AI" />

            <div className="fixed inset-0 z-40 overflow-y-auto bg-[#0F1020]/80 px-4 py-8 backdrop-blur-xl">
                <div className="mx-auto flex min-h-full max-w-5xl items-center">
                    <div className="w-full overflow-hidden rounded-[2rem] border border-white/10 bg-white shadow-2xl">
                        <div className="grid lg:grid-cols-[20rem_minmax(0,1fr)]">
                            <aside className="bg-gradient-to-br from-[#1E1B4B] via-[#5B6CF9] to-[#8B5CF6] p-8 text-white">
                                <div className="grid h-14 w-14 place-items-center rounded-2xl bg-white/15">
                                    <GraduationCap size={28} />
                                </div>
                                <h1 className="mt-6 text-3xl font-black">Construis ton profil Bac</h1>
                                <p className="mt-3 text-sm font-semibold text-white/75">
                                    4 étapes rapides pour adapter le planner et le tuteur IA à ton année, ta filière et ton rythme réel.
                                </p>
                                <div className="mt-8 space-y-3">
                                    {steps.map((label, index) => (
                                        <div key={label} className={`flex items-center gap-3 rounded-2xl px-4 py-3 ${index <= step ? 'bg-white/18' : 'bg-white/8'}`}>
                                            <span className="grid h-8 w-8 place-items-center rounded-xl bg-white text-sm font-black text-[#5B6CF9]">
                                                {index < step ? <CheckCircle2 size={16} /> : index + 1}
                                            </span>
                                            <span className="text-sm font-black">{label}</span>
                                        </div>
                                    ))}
                                </div>
                            </aside>

                            <main className="p-6 sm:p-8">
                                {toast && <Toast type={toast.type} title={toast.title} message={toast.message} />}

                                {step === 0 && (
                                    <section>
                                        <div className="flex items-center gap-3">
                                            <UserRound className="text-[#5B6CF9]" size={24} />
                                            <div>
                                                <p className="text-sm font-black uppercase tracking-[0.2em] text-[#5B6CF9]">Étape 1</p>
                                                <h2 className="text-2xl font-black text-[#1E1B4B]">Ton profil étudiant</h2>
                                            </div>
                                        </div>
                                        <div className="mt-8 grid gap-4 sm:grid-cols-2">
                                            <label className="text-sm font-bold text-[#1E1B4B]">
                                                Nom complet
                                                <input
                                                    value={name}
                                                    onChange={(event) => setName(event.target.value)}
                                                    autoFocus
                                                    className="mt-2 w-full rounded-3xl border border-[#E5E3FF] bg-[#F8F7FF] px-5 py-4 text-lg font-bold text-[#1E1B4B] outline-none focus:border-[#5B6CF9]"
                                                    placeholder="Mohammed Alami"
                                                />
                                            </label>
                                            <label className="text-sm font-bold text-[#1E1B4B]">
                                                Ville
                                                <div className="mt-2 flex items-center gap-3 rounded-3xl border border-[#E5E3FF] bg-[#F8F7FF] px-5 py-4 focus-within:border-[#5B6CF9]">
                                                    <MapPin size={18} className="text-[#5B6CF9]" />
                                                    <input
                                                        value={city}
                                                        onChange={(event) => setCity(event.target.value)}
                                                        className="min-w-0 flex-1 bg-transparent text-lg font-bold text-[#1E1B4B] outline-none"
                                                        placeholder="Casablanca"
                                                    />
                                                </div>
                                            </label>
                                        </div>
                                    </section>
                                )}

                                {step === 1 && (
                                    <section>
                                        <p className="text-sm font-black uppercase tracking-[0.2em] text-[#5B6CF9]">Étape 2</p>
                                        <h2 className="text-2xl font-black text-[#1E1B4B]">Choisis ton année</h2>
                                        <div className="mt-8 grid gap-4 sm:grid-cols-2">
                                            {[1, 2].map((year) => (
                                                <button
                                                    key={year}
                                                    type="button"
                                                    onClick={() => {
                                                        setBacYear(year);
                                                        setTrack('sciences_physiques');
                                                    }}
                                                    className={`rounded-3xl border p-6 text-left transition ${Number(bacYear) === year ? 'border-[#5B6CF9] bg-[#EEF2FF] shadow-dashboard-sm' : 'border-[#E5E3FF] bg-white hover:border-[#C7D2FE]'}`}
                                                >
                                                    <span className="text-4xl font-black text-[#1E1B4B]">{year === 1 ? '1ère Bac' : '2ème Bac'}</span>
                                                    <p className="mt-3 text-sm font-semibold text-[#6B7280]">
                                                        {year === 1 ? 'Régional, toutes filières.' : 'National avec filière et coefficients.'}
                                                    </p>
                                                </button>
                                            ))}
                                        </div>
                                    </section>
                                )}

                                {step === 2 && (
                                    <section>
                                        <p className="text-sm font-black uppercase tracking-[0.2em] text-[#5B6CF9]">Étape 3</p>
                                        <h2 className="text-2xl font-black text-[#1E1B4B]">Choisis ta filière</h2>
                                        <div className="mt-6 grid gap-3 sm:grid-cols-2">
                                            {SECOND_YEAR_TRACKS.map((item) => (
                                                <button
                                                    key={item}
                                                    type="button"
                                                    onClick={() => setTrack(item)}
                                                    className={`rounded-3xl border p-5 text-left transition ${track === item ? 'border-[#5B6CF9] bg-[#EEF2FF]' : 'border-[#E5E3FF] bg-white hover:border-[#C7D2FE]'}`}
                                                >
                                                    <p className="font-black text-[#1E1B4B]">{BAC_TRACKS[item].label}</p>
                                                    <p className="mt-2 text-xs font-bold text-[#6B7280]">{subjectsForProfile(bacYear, item).length} matières</p>
                                                </button>
                                            ))}
                                        </div>

                                        <div className="mt-6 rounded-3xl border border-[#E5E3FF] bg-white p-5">
                                            <h3 className="font-black text-[#1E1B4B]">Matières sélectionnées</h3>
                                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                                {selectedSubjects.map((subject) => (
                                                    <div key={subject.en} className="rounded-2xl bg-[#F8F7FF] p-4">
                                                        <p className="font-black text-[#1E1B4B]">{subject.icon} {subject.en}</p>
                                                        <p className="mt-1 text-sm font-semibold text-[#6B7280]">{subject.name}</p>
                                                        {subject.coeff && <span className="mt-2 inline-flex rounded-full bg-[#EDE9FE] px-3 py-1 text-xs font-black text-[#5B6CF9]">×{subject.coeff}</span>}
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    </section>
                                )}

                                {step === 3 && (
                                    <section>
                                        <div className="flex items-center gap-3">
                                            <CalendarClock className="text-[#5B6CF9]" size={24} />
                                            <div>
                                                <p className="text-sm font-black uppercase tracking-[0.2em] text-[#5B6CF9]">Étape 4</p>
                                                <h2 className="text-2xl font-black text-[#1E1B4B]">Ton rythme lycée + maison</h2>
                                            </div>
                                        </div>
                                        <div className="mt-6 rounded-3xl border border-[#E5E3FF] bg-white p-5">
                                            <h3 className="font-black text-[#1E1B4B]">Disponibilité réelle</h3>
                                            <p className="mt-1 text-sm font-semibold text-[#6B7280]">L’IA commence les sessions après ton arrivée à la maison et respecte tes jours de cours.</p>
                                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Début école
                                                    <input type="time" value={schoolStartTime} onChange={(event) => setSchoolStartTime(event.target.value)} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Sortie du lycée
                                                    <input type="time" value={schoolEndTime} onChange={(event) => setSchoolEndTime(event.target.value)} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Arrivée à la maison
                                                    <input type="time" value={arrivalHomeTime} onChange={(event) => {
                                                        setArrivalHomeTime(event.target.value);
                                                        setPreferredStudyStart(addTimeMinutes(event.target.value, 30));
                                                    }} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Début révision
                                                    <input type="time" value={preferredStudyStart} onChange={(event) => setPreferredStudyStart(event.target.value)} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Heures par jour
                                                    <input type="number" min="1" max="5" value={dailyStudyHours} onChange={(event) => setDailyStudyHours(Number(event.target.value))} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B]">
                                                    Objectif de note /20
                                                    <input type="number" min="10" max="20" step="0.5" value={targetGrade} onChange={(event) => setTargetGrade(Number(event.target.value))} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <label className="text-sm font-bold text-[#1E1B4B] sm:col-span-2">
                                                    Pause après révision (minutes)
                                                    <input type="number" min="5" max="90" value={breakDurationMinutes} onChange={(event) => setBreakDurationMinutes(Number(event.target.value))} className="mt-1 w-full rounded-2xl border border-[#E5E3FF] bg-[#F8F7FF] px-3 py-2 outline-none focus:border-[#5B6CF9]" />
                                                </label>
                                                <div className="sm:col-span-2">
                                                    <p className="text-sm font-bold text-[#1E1B4B]">Jours de cours</p>
                                                    <div className="mt-2 flex flex-wrap gap-2">
                                                        {weekDays.map((day) => (
                                                            <button
                                                                key={day.value}
                                                                type="button"
                                                                onClick={() => toggleSchoolDay(day.value)}
                                                                className={`rounded-2xl px-4 py-2 text-sm font-black transition ${schoolDays.includes(day.value) ? 'bg-[#5B6CF9] text-white' : 'bg-[#F8F7FF] text-[#6B7280] hover:bg-[#EEF2FF]'}`}
                                                            >
                                                                {day.label}
                                                            </button>
                                                        ))}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                )}

                                <div className="mt-8 flex justify-between gap-3">
                                    <button
                                        type="button"
                                        disabled={step === 0}
                                        onClick={() => setStep((current) => Math.max(0, current - 1))}
                                        className="rounded-2xl border border-[#E5E3FF] px-5 py-3 text-sm font-black text-[#6B7280] disabled:opacity-40"
                                    >
                                        Retour
                                    </button>
                                    {step < 3 ? (
                                        <Button type="button" onClick={next}>Continuer</Button>
                                    ) : (
                                        <Button type="button" loading={loading} onClick={submit}>Enregistrer mon profil</Button>
                                    )}
                                </div>
                            </main>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
