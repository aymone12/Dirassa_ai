import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Eye, EyeOff } from 'lucide-react';
import InputError from '@/Components/InputError';
import Checkbox from '@/Components/Checkbox';
import ApplicationLogo from '@/Components/ApplicationLogo';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import LightPillar from '@/Components/LightPillar';
import useI18n from '@/Hooks/useI18n';
import { useState, useEffect } from 'react';

const inputClass =
    'w-full rounded-xl border border-white/10 bg-surface-container-lowest px-4 py-2.5 text-sm text-white placeholder-on-surface-variant/60 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20 transition-colors';

export default function Login({ status, canResetPassword }) {
    const { t, dir } = useI18n();
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const [showPassword, setShowPassword] = useState(false);

    useEffect(() => {
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        return () => {
            document.documentElement.style.overflow = '';
            document.body.style.overflow = '';
        };
    }, []);

    const submit = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <div dir={dir} className="flex min-h-dvh bg-surface text-on-surface font-body-md">
            <Head title="Connexion — Dirassa AI" />

            {/* Left: Form */}
            <div className="flex min-h-0 flex-1 flex-col items-center justify-center px-6 py-8 lg:px-10">
                <div className="w-full max-w-md">
                    <div className="mb-8 flex items-center justify-between gap-4">
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-on-surface-variant transition-colors hover:border-brand-primary/50 hover:text-white"
                        >
                            <ArrowLeft size={16} />
                            {t('back')}
                        </Link>
                        <LanguageSwitcher compact />
                    </div>

                    <div className="mb-8 flex items-center gap-3 font-logo text-2xl font-bold lowercase tracking-tight text-white">
                        <ApplicationLogo className="h-8 w-auto object-contain" />
                        dirassa ai
                    </div>

                    <h1 className="mb-1 font-headline-md text-2xl font-bold text-white">{t('welcome')}</h1>
                    <p className="mb-8 text-sm text-on-surface-variant">
                        {t('loginSubtitle')}
                    </p>

                    {status && (
                        <div className="mb-4 rounded-xl border border-brand-primary/20 bg-brand-primary/10 px-4 py-3 text-sm text-brand-primary">
                            {status}
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-4">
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
                                autoFocus
                                className={inputClass}
                            />
                            <InputError message={errors.email} className="mt-1.5" />
                        </div>

                        <div>
                            <div className="mb-1.5 flex items-center justify-between">
                                <label className="text-xs font-semibold uppercase tracking-wide text-on-surface-variant">
                                    {t('password')}
                                </label>
                                {canResetPassword && (
                                    <Link
                                        href={route('password.request')}
                                        className="text-xs text-brand-primary transition-colors hover:text-white"
                                    >
                                        {t('forgotPassword')}
                                    </Link>
                                )}
                            </div>
                            <div className="relative">
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                    className={`${inputClass} pr-10`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    className="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant transition-colors hover:text-white"
                                    aria-label={showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                                >
                                    {showPassword ? <EyeOff size={18} /> : <Eye size={18} />}
                                </button>
                            </div>
                            <InputError message={errors.password} className="mt-1.5" />
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                name="remember"
                                checked={data.remember}
                                onChange={(e) => setData('remember', e.target.checked)}
                            />
                            <label className="text-sm text-on-surface-variant">{t('rememberMe')}</label>
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-xl bg-brand-primary py-3 text-sm font-bold lowercase text-white shadow-[0_0_20px_-5px_rgba(45,143,255,0.4)] transition-all hover:brightness-110 disabled:opacity-50"
                        >
                            {processing ? t('loggingIn') : t('login')}
                        </button>

                        <p className="text-center text-sm text-on-surface-variant">
                            {t('noAccount')}{' '}
                            <Link
                                href={route('register')}
                                className="font-semibold text-brand-primary transition-colors hover:text-white"
                            >
                                {t('signUp')}
                            </Link>
                        </p>
                    </form>
                </div>
            </div>

            {/* Right: LightPillar panel */}
            <div className="relative hidden min-h-0 shrink-0 overflow-hidden border-l border-white/5 lg:flex lg:w-[46%]">
                <div className="absolute inset-0 bg-surface">
                    <div style={{ width: '100%', height: '100%', position: 'relative' }}>
                        <LightPillar
                            topColor="#5227FF"
                            bottomColor="#7cb4f6"
                            intensity={1}
                            rotationSpeed={0.3}
                            glowAmount={0.002}
                            pillarWidth={3}
                            pillarHeight={0.4}
                            noiseIntensity={0.5}
                            pillarRotation={25}
                            interactive={false}
                            mixBlendMode="screen"
                            quality="high"
                        />
                    </div>
                </div>
                <div className="absolute inset-0 bg-gradient-to-b from-transparent via-surface/10 to-surface/70" />

                <div className="relative z-10 flex h-full w-full flex-col items-center px-12 pt-[12vh] text-center">
                    <div className="w-full max-w-md">
                        <div className="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-2xl border border-white/10 bg-white/5 shadow-[0_0_50px_-8px_rgba(45,143,255,0.45)] backdrop-blur-md">
                            <ApplicationLogo className="h-14 w-auto object-contain" />
                        </div>

                        <h2 className="mb-5 font-headline-md text-3xl font-bold leading-tight tracking-tight text-white lg:text-[2rem]">
                            Maîtrise ton
                            <span className="block text-brand-primary">Baccalauréat</span>
                        </h2>

                        <p className="mx-auto mb-10 max-w-sm text-base leading-relaxed text-on-surface-variant">
                            Cours vidéos · Exercices adaptatifs · Aide IA en français et arabe · Examens
                            nationaux
                        </p>

                        <div className="rounded-2xl border border-white/10 bg-black/25 p-5 text-left backdrop-blur-sm">
                            <p className="text-sm font-semibold text-brand-primary">🔒 Plateforme sécurisée</p>
                            <p className="mt-2 text-sm leading-relaxed text-on-surface-variant">
                                Tes données sont protégées. Clés API et mots de passe chiffrés. Aucune vente de
                                données.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
