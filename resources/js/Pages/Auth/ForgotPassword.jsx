import InputError from '@/Components/InputError';
import ApplicationLogo from '@/Components/ApplicationLogo';
import GridScan from '@/Components/GridScan';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import useI18n from '@/Hooks/useI18n';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Eye, EyeOff, LockKeyhole, Mail, ShieldCheck } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

const inputClass =
    'w-full rounded-xl border border-white/10 bg-white/10 px-4 py-3 text-sm text-white placeholder-white/40 outline-none backdrop-blur focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20';

const copy = {
    fr: {
        title: 'Réinitialiser le mot de passe',
        emailText: 'Entre ton email pour recevoir un code sécurisé dans ta boîte de réception.',
        codeTitle: 'Entre le code de vérification',
        codeText: 'Le code de réinitialisation a été envoyé à ton email.',
        passwordTitle: 'Créer un nouveau mot de passe',
        passwordText: 'Choisis un mot de passe fort de 8 caractères minimum.',
        email: 'Email',
        send: 'Envoyer le code',
        verify: 'Vérifier le code',
        password: 'Nouveau mot de passe',
        confirm: 'Confirmer le mot de passe',
        finish: 'Changer le mot de passe',
        resend: 'Renvoyer le code',
        wait: 'Renvoyer après',
        backLogin: 'Retour connexion',
    },
    ar: {
        title: 'إعادة تعيين كلمة المرور',
        emailText: 'أدخل بريدك الإلكتروني لتلقي رمز آمن في علبة الرسائل.',
        codeTitle: 'أدخل رمز التحقق',
        codeText: 'تم إرسال رمز إعادة التعيين إلى بريدك الإلكتروني.',
        passwordTitle: 'إنشاء كلمة مرور جديدة',
        passwordText: 'اختر كلمة مرور قوية لا تقل عن 8 أحرف.',
        email: 'البريد الإلكتروني',
        send: 'إرسال الرمز',
        verify: 'تأكيد الرمز',
        password: 'كلمة مرور جديدة',
        confirm: 'تأكيد كلمة المرور',
        finish: 'تغيير كلمة المرور',
        resend: 'إعادة إرسال الرمز',
        wait: 'إعادة الإرسال بعد',
        backLogin: 'العودة لتسجيل الدخول',
    },
    en: {
        title: 'Reset password',
        emailText: 'Enter your email to receive a secure code in your inbox.',
        codeTitle: 'Enter verification code',
        codeText: 'The reset code was sent to your email.',
        passwordTitle: 'Create a new password',
        passwordText: 'Choose a strong password with at least 8 characters.',
        email: 'Email',
        send: 'Send code',
        verify: 'Verify code',
        password: 'New password',
        confirm: 'Confirm password',
        finish: 'Change password',
        resend: 'Resend code',
        wait: 'Resend after',
        backLogin: 'Back to login',
    },
};

export default function ForgotPassword({ status, step = 'email', email = '' }) {
    const { locale, dir } = useI18n();
    const text = copy[locale] ?? copy.fr;
    const codeRefs = useRef([]);
    const [activeStep, setActiveStep] = useState(step);
    const [showPassword, setShowPassword] = useState(false);
    const [showConfirmation, setShowConfirmation] = useState(false);
    const [countdown, setCountdown] = useState(step === 'code' ? 40 : 0);

    const { data, setData, post, processing, errors, reset } = useForm({
        email: email ?? '',
        code: '',
        password: '',
        password_confirmation: '',
    });

    const digits = useMemo(() => data.code.padEnd(6, ' ').slice(0, 6).split(''), [data.code]);

    useEffect(() => {
        setActiveStep(step);
        if (email) setData('email', email);
        if (step === 'code') setCountdown(40);
    }, [step, email]);

    useEffect(() => {
        if (countdown <= 0) return undefined;
        const timer = window.setTimeout(() => setCountdown((value) => value - 1), 1000);
        return () => window.clearTimeout(timer);
    }, [countdown]);

    const sendCode = (e) => {
        e.preventDefault();
        post(route('password.email'), {
            preserveScroll: true,
            onSuccess: () => {
                setActiveStep('code');
                setCountdown(40);
            },
        });
    };

    const verifyCode = (e) => {
        e.preventDefault();
        post(route('password.code.verify'), {
            preserveScroll: true,
            onSuccess: () => setActiveStep('password'),
        });
    };

    const submitPassword = (e) => {
        e.preventDefault();
        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const updateCode = (index, value) => {
        const clean = value.replace(/\D/g, '').slice(-1);
        const next = digits.map((digit) => (digit === ' ' ? '' : digit));
        next[index] = clean;
        setData('code', next.join('').slice(0, 6));
        if (clean && index < 5) codeRefs.current[index + 1]?.focus();
    };

    return (
        <div dir={dir} className="relative flex min-h-dvh items-center justify-center overflow-x-clip bg-[#0A0A0F] px-4 py-10 text-white">
            <Head title={`${text.title} — Dirassa AI`} />

            <div className="absolute inset-0 opacity-80">
                <GridScan
                    sensitivity={0.55}
                    lineThickness={1}
                    linesColor="#2F293A"
                    gridScale={0.1}
                    scanColor="#5979ef"
                    scanOpacity={0.4}
                    enablePost
                    bloomIntensity={0.6}
                    chromaticAberration={0.002}
                    noiseIntensity={0.01}
                    lineJitter={0.1}
                    scanGlow={0.5}
                    scanSoftness={2}
                    enableWebcam={false}
                    showPreview={false}
                />
            </div>
            <div className="absolute inset-0 bg-gradient-to-br from-[#0A0A0F]/95 via-[#111118]/80 to-[#5979ef]/15" />

            <div className="relative z-10 w-full max-w-md rounded-[2rem] border border-white/10 bg-white/[0.06] p-6 shadow-2xl backdrop-blur-xl sm:p-8">
                <div className="mb-8 flex items-center justify-between gap-4">
                    <Link href={route('login')} className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-white/70 hover:text-white">
                        <ArrowLeft size={16} />
                        {text.backLogin}
                    </Link>
                    <LanguageSwitcher compact />
                </div>

                <div className="mb-8 text-center">
                    <ApplicationLogo className="mx-auto mb-4 h-12 w-auto object-contain" />
                    <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-primary/15 text-brand-primary">
                        {activeStep === 'email' && <Mail size={22} />}
                        {activeStep === 'code' && <ShieldCheck size={22} />}
                        {activeStep === 'password' && <LockKeyhole size={22} />}
                    </div>
                    <h1 className="text-2xl font-bold">
                        {activeStep === 'email' && text.title}
                        {activeStep === 'code' && text.codeTitle}
                        {activeStep === 'password' && text.passwordTitle}
                    </h1>
                    <p className="mt-2 text-sm leading-relaxed text-white/55">
                        {activeStep === 'email' && text.emailText}
                        {activeStep === 'code' && text.codeText}
                        {activeStep === 'password' && text.passwordText}
                    </p>
                </div>

                {status && (
                    <div className="mb-5 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-300">
                        {status}
                    </div>
                )}

                {activeStep === 'email' && (
                    <form onSubmit={sendCode} className="space-y-4">
                        <div>
                            <label className="mb-2 block text-xs font-bold uppercase tracking-widest text-white/50">{text.email}</label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                className={inputClass}
                                placeholder="toi@gmail.com"
                                autoFocus
                                required
                            />
                            <InputError message={errors.email} className="mt-2" />
                        </div>
                        <button disabled={processing} className="w-full rounded-xl bg-brand-primary py-3 text-sm font-bold text-white transition hover:brightness-110 disabled:opacity-60">
                            {processing ? '...' : text.send}
                        </button>
                    </form>
                )}

                {activeStep === 'code' && (
                    <form onSubmit={verifyCode} className="space-y-5">
                        <div className="flex justify-center gap-2">
                            {digits.map((digit, index) => (
                                <input
                                    key={index}
                                    ref={(node) => (codeRefs.current[index] = node)}
                                    value={digit === ' ' ? '' : digit}
                                    onChange={(e) => updateCode(index, e.target.value)}
                                    className="h-12 w-11 rounded-xl border border-white/10 bg-white/10 text-center text-lg font-bold text-white outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20"
                                    inputMode="numeric"
                                    maxLength={1}
                                />
                            ))}
                        </div>
                        <InputError message={errors.code} className="text-center" />
                        <button disabled={processing || data.code.length !== 6} className="w-full rounded-xl bg-brand-primary py-3 text-sm font-bold text-white transition hover:brightness-110 disabled:opacity-50">
                            {processing ? '...' : text.verify}
                        </button>
                        <button
                            type="button"
                            disabled={processing || countdown > 0}
                            onClick={sendCode}
                            className="w-full text-center text-xs font-semibold text-brand-primary disabled:text-white/35"
                        >
                            {countdown > 0 ? `${text.wait} ${countdown}s` : text.resend}
                        </button>
                    </form>
                )}

                {activeStep === 'password' && (
                    <form onSubmit={submitPassword} className="space-y-4">
                        <PasswordField label={text.password} value={data.password} setValue={(value) => setData('password', value)} visible={showPassword} setVisible={setShowPassword} />
                        <InputError message={errors.password} className="mt-2" />
                        <PasswordField label={text.confirm} value={data.password_confirmation} setValue={(value) => setData('password_confirmation', value)} visible={showConfirmation} setVisible={setShowConfirmation} />
                        <InputError message={errors.password_confirmation} className="mt-2" />
                        <button disabled={processing} className="w-full rounded-xl bg-brand-primary py-3 text-sm font-bold text-white transition hover:brightness-110 disabled:opacity-60">
                            {processing ? '...' : text.finish}
                        </button>
                    </form>
                )}
            </div>
        </div>
    );
}

function PasswordField({ label, value, setValue, visible, setVisible }) {
    return (
        <div>
            <label className="mb-2 block text-xs font-bold uppercase tracking-widest text-white/50">{label}</label>
            <div className="relative">
                <input
                    type={visible ? 'text' : 'password'}
                    value={value}
                    onChange={(e) => setValue(e.target.value)}
                    className={`${inputClass} pr-11`}
                    required
                />
                <button
                    type="button"
                    onClick={() => setVisible(!visible)}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-white/45 hover:text-white"
                >
                    {visible ? <EyeOff size={18} /> : <Eye size={18} />}
                </button>
            </div>
        </div>
    );
}
