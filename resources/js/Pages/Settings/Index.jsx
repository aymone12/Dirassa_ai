import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Save } from 'lucide-react';
import AppLayout from '../../Components/Layout/AppLayout';
import useI18n from '@/Hooks/useI18n';

export default function SettingsIndex() {
    const { auth } = usePage().props;
    const { t } = useI18n();
    const [name, setName]     = useState(auth?.user?.name ?? '');
    const [email, setEmail]   = useState(auth?.user?.email ?? '');
    const [lang, setLang]     = useState(auth?.user?.preferred_language ?? 'fr');
    const [saving, setSaving] = useState(false);
    const [success, setSuc]   = useState(false);

    const handleSave = (e) => {
        e.preventDefault();
        setSaving(true);
        router.patch('/profile', { name, email, preferred_language: lang }, {
            onSuccess: () => { setSuc(true); setTimeout(() => setSuc(false), 3000); },
            onFinish: () => setSaving(false),
        });
    };

    return (
        <AppLayout title={t('settings')}>
            <Head title={`${t('settings')} — Dirassa AI`} />

            <div className="mx-auto max-w-2xl space-y-6">
                <div>
                    <h2 className="text-xl font-bold text-white">{t('settings')}</h2>
                    <p className="text-sm text-[#6B6B7A]">{t('manageProfilePreferences')}</p>
                </div>

                <form onSubmit={handleSave} className="rounded-2xl border border-white/6 bg-[#16161F] p-6 space-y-5">
                    <h3 className="text-sm font-semibold text-white">{t('profileInformation')}</h3>

                    <div>
                        <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#6B6B7A]">{t('fullName')}</label>
                        <input
                            type="text"
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            className="w-full rounded-xl border border-white/10 bg-[#111118] px-4 py-2.5 text-sm text-white focus:border-[#F5A623] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#6B6B7A]">{t('email')}</label>
                        <input
                            type="email"
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            className="w-full rounded-xl border border-white/10 bg-[#111118] px-4 py-2.5 text-sm text-white focus:border-[#F5A623] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-[#6B6B7A]">{t('language')}</label>
                        <select
                            value={lang}
                            onChange={(e) => setLang(e.target.value)}
                            className="w-full rounded-xl border border-white/10 bg-[#111118] px-4 py-2.5 text-sm text-white focus:border-[#F5A623] focus:outline-none"
                        >
                            <option value="fr">Français</option>
                            <option value="ar">العربية</option>
                            <option value="en">English</option>
                        </select>
                    </div>

                    <div className="pt-2 flex items-center justify-between">
                        {success && (
                            <p className="text-xs text-[#22C55E]">{t('savedChanges')}</p>
                        )}
                        <button
                            type="submit"
                            disabled={saving}
                            className="ml-auto flex items-center gap-2 rounded-xl bg-[#F5A623] px-5 py-2.5 text-sm font-bold text-[#0A0A0F] hover:bg-[#FFD166] transition-colors disabled:opacity-50"
                        >
                            <Save size={14} />
                            {saving ? t('saving') : t('save')}
                        </button>
                    </div>
                </form>

                {/* Subscription section */}
                <div className="rounded-2xl border border-white/6 bg-[#16161F] p-6">
                    <h3 className="mb-3 text-sm font-semibold text-white">{t('subscription')}</h3>
                    <div className="flex items-center justify-between">
                        <div>
                            <p className="text-sm text-[#F0EEE8]">{t('currentPlan')} : <span className="font-bold text-[#F5A623]">{t('free')}</span></p>
                            <p className="text-xs text-[#6B6B7A]">{t('upgradeToPro')}</p>
                        </div>
                        <a
                            href="/billing"
                            className="rounded-xl bg-[#7C6AF7] px-4 py-2 text-sm font-semibold text-white hover:bg-[#9b8aff] transition-colors"
                        >
                            {t('viewPlans')}
                        </a>
                    </div>
                </div>

                {/* Notifications section */}
                <div className="rounded-2xl border border-white/6 bg-[#16161F] p-6">
                    <h3 className="mb-4 text-sm font-semibold text-white">{t('notifications')}</h3>
                    <div className="space-y-3">
                        {[
                            { label: t('dailyReviewReminders'), defaultOn: true },
                            { label: t('exerciseResults'), defaultOn: true },
                            { label: t('aiExercisesReady'), defaultOn: true },
                            { label: t('remediationSuggestions'), defaultOn: false },
                        ].map((n) => (
                            <div key={n.label} className="flex items-center justify-between">
                                <p className="text-sm text-[#F0EEE8]">{n.label}</p>
                                <div
                                    className={`relative h-5 w-9 rounded-full transition-colors ${
                                        n.defaultOn ? 'bg-[#F5A623]' : 'bg-white/10'
                                    }`}
                                >
                                    <div
                                        className={`absolute top-0.5 h-4 w-4 rounded-full bg-white transition-transform ${
                                            n.defaultOn ? 'translate-x-4' : 'translate-x-0.5'
                                        }`}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
