import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Atom, Eye, EyeOff, CheckCircle2, XCircle } from 'lucide-react';
import InputError from '@/Components/InputError';
import ApplicationLogo from '@/Components/ApplicationLogo';
import DarkVeil from '@/Components/DarkVeil';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import useI18n from '@/Hooks/useI18n';
import { useState, useEffect } from 'react';

const inputClass =
    'w-full rounded-xl border border-white/10 bg-surface-container-lowest px-4 py-2.5 text-sm text-white placeholder-on-surface-variant/60 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20 transition-colors';

export default function Register() {
    const { t, dir } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const [showPassword, setShowPassword] = useState(false);
    const [showPasswordConfirmation, setShowPasswordConfirmation] = useState(false);

    useEffect(() => {
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        return () => {
            document.documentElement.style.overflow = '';
            document.body.style.overflow = '';
        };
    }, []);

    const calculateStrength = (password) => {
        let strength = 0;
        if (password.length >= 8) strength += 1;
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[a-z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^A-Za-z0-9]/.test(password)) strength += 1;
        return strength;
    };

    const strength = calculateStrength(data.password);

    const getStrengthColor = () => {
        if (data.password.length === 0) return 'bg-white/10';
        if (strength <= 2) return 'bg-red-500';
        if (strength <= 4) return 'bg-yellow-500';
        return 'bg-green-500';
    };

    const getStrengthLabel = () => {
        if (data.password.length === 0) return '';
        if (strength <= 2) return 'Faible';
        if (strength <= 4) return 'Moyen';
        return 'Fort';
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <div dir={dir} className="flex min-h-dvh bg-surface text-on-surface font-body-md">
            <Head title="Créer un compte — Dirassa AI" />

            {/* Left: Form — scrolls internally, no page scrollbar */}
            <div className="flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain px-6 py-6 lg:px-10 lg:py-8 [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                <div className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-4">
                    <div className="mb-6 flex items-center justify-between gap-4">
                        <Link
                            href={route('login')}
                            className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-on-surface-variant transition-colors hover:border-brand-primary/50 hover:text-white"
                        >
                            <ArrowLeft size={16} />
                            {t('backToLogin')}
                        </Link>
                        <LanguageSwitcher compact />
                    </div>

                    <Link
                        href="/"
                        className="mb-6 flex items-center gap-3 font-logo text-2xl font-bold lowercase tracking-tight text-white"
                    >
                        <ApplicationLogo className="h-8 w-auto object-contain" />
                        dirassa ai
                    </Link>

                    <div className="mb-5 inline-flex w-fit items-center gap-2 rounded-full border border-brand-primary/30 bg-brand-primary/10 px-4 py-1.5">
                        <Atom size={14} className="text-brand-primary" />
                        <span className="text-xs font-semibold text-brand-primary">
                            Plateforme BAC Sciences SVT
                        </span>
                    </div>

                    <h1 className="mb-1 font-headline-md text-2xl font-bold text-white">{t('createAccount')}</h1>
                    <p className="mb-6 text-sm text-on-surface-variant">
                        {t('registerSubtitle')}
                    </p>

                    <form onSubmit={submit} className="space-y-3.5">
                        <div>
                            <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {t('fullName')}
                            </label>
                            <input
                                type="text"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="Mohammed Alami"
                                required
                                autoFocus
                                className={inputClass}
                            />
                            <InputError message={errors.name} className="mt-1.5" />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {t('email')}
                            </label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                placeholder="toi@gmail.com"
                                required
                                className={inputClass}
                            />
                            <InputError message={errors.email} className="mt-1.5" />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {t('password')}
                            </label>
                            <div className="relative">
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="Min. 8 caractères, majuscule, chiffre, symbole"
                                    required
                                    className={`${inputClass} pr-10`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    className="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-white transition-colors"
                                    aria-label={showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                                >
                                    {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                                </button>
                            </div>

                            {data.password.length > 0 && (
                                <div className="mt-2.5 rounded-lg border border-white/5 bg-white/[0.02] p-2.5">
                                    <div className="mb-1.5 flex items-center justify-between">
                                        <span className="text-[11px] text-on-surface-variant">Force du mot de passe</span>
                                        <span
                                            className={`text-[11px] font-bold ${
                                                strength <= 2
                                                    ? 'text-red-500'
                                                    : strength <= 4
                                                      ? 'text-yellow-500'
                                                      : 'text-green-500'
                                            }`}
                                        >
                                            {getStrengthLabel()}
                                        </span>
                                    </div>
                                    <div className="mb-2 flex h-1 gap-1">
                                        {[1, 2, 3, 4, 5].map((level) => (
                                            <div
                                                key={level}
                                                className={`h-full flex-1 rounded-full transition-colors duration-300 ${
                                                    level <= strength ? getStrengthColor() : 'bg-white/10'
                                                }`}
                                            />
                                        ))}
                                    </div>
                                    <div className="grid grid-cols-2 gap-1.5 text-[10px] text-on-surface-variant">
                                        {[
                                            { ok: data.password.length >= 8, label: '8+ caractères' },
                                            { ok: /[A-Z]/.test(data.password), label: 'Majuscule' },
                                            { ok: /[0-9]/.test(data.password), label: 'Chiffre' },
                                            { ok: /[^A-Za-z0-9]/.test(data.password), label: 'Symbole ($@!...)' },
                                        ].map((rule) => (
                                            <div key={rule.label} className="flex items-center gap-1">
                                                {rule.ok ? (
                                                    <CheckCircle2 size={11} className="shrink-0 text-green-500" />
                                                ) : (
                                                    <XCircle size={11} className="shrink-0 text-white/20" />
                                                )}
                                                {rule.label}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <InputError message={errors.password} className="mt-1.5" />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                {t('passwordConfirm')}
                            </label>
                            <div className="relative">
                                <input
                                    type={showPasswordConfirmation ? 'text' : 'password'}
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    required
                                    className={`${inputClass} pr-10`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPasswordConfirmation(!showPasswordConfirmation)}
                                    className="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-white transition-colors"
                                    aria-label={
                                        showPasswordConfirmation
                                            ? 'Masquer la confirmation'
                                            : 'Afficher la confirmation'
                                    }
                                >
                                    {showPasswordConfirmation ? <EyeOff size={18} /> : <Eye size={18} />}
                                </button>
                            </div>
                            <InputError message={errors.password_confirmation} className="mt-1.5" />
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-brand-primary py-3 text-sm font-bold lowercase text-white shadow-[0_0_20px_-5px_rgba(45,143,255,0.4)] transition-all hover:brightness-110 disabled:opacity-50"
                        >
                            {processing ? t('creatingAccount') : t('createMyAccount')}
                        </button>

                        <p className="pb-2 text-center text-sm text-on-surface-variant">
                            {t('alreadyAccount')}{' '}
                            <Link
                                href={route('login')}
                                className="font-semibold text-brand-primary transition-colors hover:text-white"
                            >
                                {t('login')}
                            </Link>
                        </p>
                    </form>
                </div>
            </div>

            {/* Right: DarkVeil panel — fixed, no scroll */}
            <div className="relative hidden min-h-0 shrink-0 overflow-hidden border-l border-white/5 lg:flex lg:w-[46%]">
                <div className="absolute inset-0">
                    <DarkVeil
                        hueShift={0}
                        noiseIntensity={0}
                        scanlineIntensity={0}
                        speed={0.6}
                        scanlineFrequency={0}
                        warpAmount={0}
                        resolutionScale={1}
                    />
                </div>
                <div className="absolute inset-0 bg-gradient-to-b from-transparent via-surface/10 to-surface/60" />

                <div className="relative z-10 flex h-full w-full flex-col items-center px-12 pt-[10vh] text-center lg:pt-[12vh]">
                    <div className="w-full max-w-md">
                        <div className="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-2xl border border-white/10 bg-white/5 shadow-[0_0_50px_-8px_rgba(45,143,255,0.45)] backdrop-blur-md">
                            <ApplicationLogo className="h-14 w-auto object-contain" />
                        </div>

                        <h2 className="mb-5 font-headline-md text-3xl font-bold leading-tight tracking-tight text-white lg:text-[2rem]">
                            Prépare ton BAC SVT
                            <span className="block text-brand-primary">comme un pro</span>
                        </h2>

                        <p className="mx-auto mb-10 max-w-sm text-base leading-relaxed text-on-surface-variant">
                            Vidéos sélectionnées par l&apos;IA, exercices personnalisés, aide instantanée et examens
                            nationaux — tout ce qu&apos;il faut pour réussir.
                        </p>

                        <div className="grid grid-cols-3 gap-4">
                            {[
                                { n: '500+', l: 'cours BAC' },
                                { n: '10K+', l: 'exercices' },
                                { n: '10 ans', l: "d'examens" },
                            ].map((s) => (
                                <div
                                    key={s.l}
                                    className="rounded-xl border border-white/10 bg-black/25 px-2 py-4 backdrop-blur-sm"
                                >
                                    <p className="text-xl font-bold text-brand-primary">{s.n}</p>
                                    <p className="mt-1 text-xs text-on-surface-variant">{s.l}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
