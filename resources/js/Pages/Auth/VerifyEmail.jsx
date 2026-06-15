import PrimaryButton from '@/Components/PrimaryButton';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/Components/InputError';
import { useState, useRef } from 'react';

export default function VerifyEmail({ status }) {
    const { data, setData, post: postCode, processing: processingCode, errors } = useForm({
        code: '',
    });

    const { post: postResend, processing: processingResend } = useForm({});

    const submitCode = (e) => {
        e.preventDefault();
        postCode(route('verification.verify.code'));
    };

    const resendEmail = (e) => {
        e.preventDefault();
        postResend(route('verification.send'));
    };

    return (
        <GuestLayout>
            <Head title="Vérification de l'email — Dirassa AI" />

            <div className="mb-6 text-sm text-on-surface-variant text-center">
                Merci pour votre inscription ! Avant de commencer, veuillez vérifier votre adresse email en saisissant le code à 6 chiffres que nous venons de vous envoyer.
            </div>

            {status === 'verification-link-sent' && (
                <div className="mb-6 rounded-xl bg-brand-primary/10 border border-brand-primary/20 px-4 py-3 text-sm text-brand-primary text-center">
                    Un nouveau code de vérification a été envoyé à votre adresse email.
                </div>
            )}

            <form onSubmit={submitCode} className="space-y-6">
                <div>
                    <label className="mb-2 block text-xs font-semibold uppercase tracking-wide text-on-surface-variant text-center">
                        Code de vérification
                    </label>
                    <input
                        type="text"
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value)}
                        placeholder="123456"
                        maxLength="6"
                        required
                        autoFocus
                        className="w-full text-center text-2xl tracking-[0.5em] font-bold rounded-xl border border-white/10 bg-surface-container-lowest px-4 py-3 text-white placeholder-on-surface-variant/30 focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                    />
                    <InputError message={errors.code} className="mt-2 text-center" />
                </div>

                <div className="flex flex-col gap-4">
                    <PrimaryButton disabled={processingCode} className="w-full">
                        {processingCode ? 'Vérification...' : 'Vérifier mon email'}
                    </PrimaryButton>

                    <div className="flex items-center justify-between mt-4 border-t border-white/10 pt-4">
                        <button
                            type="button"
                            onClick={resendEmail}
                            disabled={processingResend}
                            className="text-sm text-brand-primary hover:text-white transition-colors disabled:opacity-50"
                        >
                            {processingResend ? 'Envoi en cours...' : 'Renvoyer le code'}
                        </button>

                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            className="text-sm text-on-surface-variant hover:text-white transition-colors"
                        >
                            Déconnexion
                        </Link>
                    </div>
                </div>
            </form>
        </GuestLayout>
    );
}
