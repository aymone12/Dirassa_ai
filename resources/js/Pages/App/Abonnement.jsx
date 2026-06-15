// resources/js/Pages/App/Abonnement.jsx - Subscription management page.

import { Head, router, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ArrowRight, CheckCircle, ChevronDown, CreditCard, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import AppLayout from '@/Components/Layout/AppLayout';
import Card from '@/Components/common/Card';
import Modal from '@/Components/common/Modal';
import Toast from '@/Components/common/Toast';
import useI18n from '@/Hooks/useI18n';

function planLabel(plan, t) {
    return plan === 'famille' ? t('family') : plan === 'premium' ? 'Premium' : t('free');
}

function planBadgeClass(plan) {
    if (plan === 'premium') return 'bg-gradient-to-r from-[#5B6CF9] to-[#8B5CF6] text-white';
    if (plan === 'famille') return 'bg-[#EDE9FE] text-[#7C3AED]';
    return 'bg-gray-100 text-gray-600';
}

function formatDate(date, locale) {
    if (!date) return null;

    return new Intl.DateTimeFormat(locale, {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(new Date(date));
}

function Feature({ children, included = true }) {
    const Icon = included ? CheckCircle : X;

    return (
        <li className={`flex items-start gap-3 text-sm font-semibold ${included ? 'text-[#1E1B4B]' : 'text-[#9CA3AF]'}`}>
            <Icon size={17} className={`mt-0.5 shrink-0 ${included ? 'text-[#10B981]' : 'text-[#9CA3AF]'}`} />
            <span>{children}</span>
        </li>
    );
}

function PricingCard({ plan, currentPlan, billingCycle, onChoose, t }) {
    const isCurrent = currentPlan === plan.id;
    const price = billingCycle === 'annual' ? plan.annualPrice : plan.monthlyPrice;

    return (
        <motion.div
            variants={{
                initial: { opacity: 0, y: 16 },
                animate: { opacity: 1, y: 0 },
            }}
            className={`relative rounded-2xl bg-white p-8 shadow-dashboard-sm ${
                plan.id === 'premium'
                    ? 'border-2 border-[#5B6CF9]'
                    : plan.id === 'famille'
                    ? 'border border-[#8B5CF6]'
                    : 'border border-[#E5E3FF]'
            }`}
        >
            {plan.id === 'premium' && (
                <span className="absolute right-5 top-5 rounded-full bg-gradient-to-r from-[#5B6CF9] to-[#8B5CF6] px-3 py-1 text-xs font-black text-white">
                    {t('popular')}
                </span>
            )}

            <div className="mb-7">
                <h2 className="text-xl font-black text-[#1E1B4B]">{plan.name}</h2>
                <div className="mt-4 flex items-end gap-1">
                    <span className="text-4xl font-black text-[#1E1B4B] transition-all duration-300">{price}</span>
                    <span className="pb-1 text-sm font-semibold text-[#6B7280]">MAD/{t('month')}</span>
                </div>
            </div>

            <ul className="mb-8 space-y-3">
                {plan.features.map((feature) => (
                    <Feature key={feature}>{feature}</Feature>
                ))}
                {(plan.excluded ?? []).map((feature) => (
                    <Feature key={feature} included={false}>{feature}</Feature>
                ))}
            </ul>

            <button
                type="button"
                disabled={isCurrent}
                onClick={() => onChoose(plan.id)}
                className={`w-full rounded-xl px-5 py-3 text-sm font-black transition disabled:cursor-not-allowed disabled:opacity-70 ${
                    isCurrent
                        ? 'border border-[#E5E3FF] bg-white text-[#6B7280]'
                        : plan.id === 'premium'
                        ? 'bg-gradient-to-br from-[#5B6CF9] to-[#8B5CF6] text-white shadow-dashboard-sm hover:shadow-dashboard-md'
                        : plan.id === 'famille'
                        ? 'bg-[#8B5CF6] text-white hover:brightness-110'
                        : 'border border-[#E5E3FF] bg-white text-[#1E1B4B] hover:bg-[#F1F0FF]'
                }`}
            >
                {isCurrent ? t('currentPlanButton') : plan.button}
            </button>
        </motion.div>
    );
}

export default function Abonnement({ current_plan = 'gratuit', subscription_status = 'inactive', subscription_expires_at = null }) {
    const { flash = {} } = usePage().props;
    const { t, locale } = useI18n();
    const [billingCycle, setBillingCycle] = useState('monthly');
    const [openFaq, setOpenFaq] = useState(null);
    const [confirmCancel, setConfirmCancel] = useState(false);
    const currentPlan = current_plan === 'free' ? 'gratuit' : current_plan;
    const isActive = subscription_status === 'active';
    const expiresAt = formatDate(subscription_expires_at, locale);
    const faqs = useMemo(() => [
        { question: t('faqChangePlanQuestion'), answer: t('faqChangePlanAnswer') },
        { question: t('faqCmiQuestion'), answer: t('faqCmiAnswer') },
        { question: t('faqRenewQuestion'), answer: t('faqRenewAnswer') },
        { question: t('faqTrialQuestion'), answer: t('faqTrialAnswer') },
    ], [t]);

    const plans = useMemo(() => [
        {
            id: 'gratuit',
            name: 'GRATUIT',
            monthlyPrice: 0,
            annualPrice: 0,
            features: [t('tenCourses'), t('thirtyExercises'), t('threeAiQuestionsWeekly')],
            excluded: [t('officialExams'), t('pdfCorrections'), t('unlimitedAi')],
            button: t('currentPlanButton'),
        },
        {
            id: 'premium',
            name: 'PREMIUM ⭐',
            monthlyPrice: 49,
            annualPrice: 34,
            features: [
                t('unlimitedCourses'),
                t('unlimitedExercises'),
                t('unlimitedAi'),
                t('officialExams'),
                t('pdfCorrections'),
                t('aiPlanning'),
                t('unlimitedHomeworkHelp'),
                t('prioritySupport'),
            ],
            button: t('choosePremium'),
        },
        {
            id: 'famille',
            name: 'FAMILLE',
            monthlyPrice: 79,
            annualPrice: 55,
            features: [
                t('allPremium'),
                t('twoStudentAccounts'),
                t('parentDashboardFeature'),
                t('weeklyEmailReports'),
                t('parentalTracking'),
            ],
            button: t('chooseFamily'),
        },
    ], [t]);

    const choosePlan = (plan) => {
        if (plan === 'gratuit' || plan === currentPlan) return;
        router.post('/abonnement/upgrade', { plan });
    };

    const cancelSubscription = () => {
        router.post('/abonnement/cancel', {}, {
            onFinish: () => setConfirmCancel(false),
        });
    };

    return (
        <AppLayout title={t('subscription')}>
            <Head title={`${t('subscription')} — Dirassa AI`} />

            <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.3 }}
                className="min-w-0 space-y-6 bg-[#F8F7FF]"
            >
                {flash.success && <Toast type="success" title={t('success')} message={flash.success} />}

                <Card animated={false}>
                    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div>
                            <p className="text-sm font-bold uppercase tracking-[0.18em] text-[#6B7280]">{t('currentSubscription')}</p>
                            <span className={`mt-3 inline-flex rounded-full px-4 py-1.5 text-sm font-black ${planBadgeClass(currentPlan)}`}>
                                {planLabel(currentPlan, t)}
                            </span>
                        </div>
                        <div className="text-sm font-bold text-[#6B7280]">
                            {isActive && expiresAt ? t('expiresOn', { date: expiresAt }) : t('inactive')}
                        </div>
                    </div>

                    {currentPlan === 'gratuit' && (
                        <div className="mt-5 flex flex-col justify-between gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] p-4 sm:flex-row sm:items-center">
                            <p className="font-bold text-[#B45309]">{t('unlockPremiumPrompt')}</p>
                            <button type="button" onClick={() => choosePlan('premium')} className="inline-flex items-center gap-2 text-sm font-black text-[#B45309]">
                                {t('unlock')} <ArrowRight size={16} />
                            </button>
                        </div>
                    )}
                </Card>

                <div className="flex justify-center">
                    <div className="inline-flex rounded-2xl border border-[#E5E3FF] bg-white p-1 shadow-dashboard-sm">
                        <button
                            type="button"
                            onClick={() => setBillingCycle('monthly')}
                            className={`rounded-xl px-5 py-2 text-sm font-black transition ${billingCycle === 'monthly' ? 'bg-[#1E1B4B] text-white' : 'text-[#6B7280] hover:bg-[#F1F0FF]'}`}
                        >
                            {t('monthly')}
                        </button>
                        <button
                            type="button"
                            onClick={() => setBillingCycle('annual')}
                            className={`rounded-xl px-5 py-2 text-sm font-black transition ${billingCycle === 'annual' ? 'bg-[#1E1B4B] text-white' : 'text-[#6B7280] hover:bg-[#F1F0FF]'}`}
                        >
                            {t('annual')} <span className="ml-2 rounded-full bg-[#D1FAE5] px-2 py-0.5 text-xs text-[#047857]">-30%</span>
                        </button>
                    </div>
                </div>

                <motion.section
                    variants={{ animate: { transition: { staggerChildren: 0.08 } } }}
                    initial="initial"
                    animate="animate"
                    className="grid gap-6 xl:grid-cols-3"
                >
                    {plans.map((plan) => (
                        <PricingCard
                            key={plan.id}
                            plan={plan}
                            currentPlan={currentPlan}
                            billingCycle={billingCycle}
                            onChoose={choosePlan}
                            t={t}
                        />
                    ))}
                </motion.section>

                <Card animated={false}>
                    <h2 className="text-lg font-black text-[#1E1B4B]">{t('paymentMethods')}</h2>
                    <div className="mt-4 flex flex-wrap gap-3">
                        {[`💳 ${t('cmiPayment')}`, `🅿 ${t('paypalPayment')}`, `🏦 ${t('bankTransferPayment')}`].map((method) => (
                            <span key={method} className="rounded-lg border border-[#E5E3FF] px-4 py-2 text-sm font-bold text-[#1E1B4B]">
                                {method}
                            </span>
                        ))}
                    </div>
                </Card>

                {currentPlan !== 'gratuit' && (
                    <Card animated={false} className="border-[#FECACA]">
                        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                            <div>
                                <h2 className="text-lg font-black text-[#B91C1C]">{t('subscription')}</h2>
                                <p className="mt-1 text-sm text-[#6B7280]">{t('confirmCancelBody')}</p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setConfirmCancel(true)}
                                className="rounded-xl border border-[#EF4444] px-5 py-3 text-sm font-black text-[#EF4444] transition hover:bg-red-50"
                            >
                                {t('cancelSubscription')}
                            </button>
                        </div>
                    </Card>
                )}

                <Card animated={false}>
                    <h2 className="text-lg font-black text-[#1E1B4B]">{t('faq')}</h2>
                    <div className="mt-4 divide-y divide-[#E5E3FF]">
                        {faqs.map((faq, index) => {
                            const open = openFaq === index;

                            return (
                                <button
                                    key={faq.question}
                                    type="button"
                                    onClick={() => setOpenFaq(open ? null : index)}
                                    className="w-full py-4 text-left"
                                >
                                    <span className="flex items-center justify-between gap-4">
                                        <span className="font-bold text-[#1E1B4B]">{faq.question}</span>
                                        <ChevronDown size={18} className={`shrink-0 text-[#6B7280] transition-transform ${open ? 'rotate-180' : ''}`} />
                                    </span>
                                    {open && <span className="mt-3 block text-sm text-[#6B7280]">{faq.answer}</span>}
                                </button>
                            );
                        })}
                    </div>
                </Card>
            </motion.div>

            <Modal
                open={confirmCancel}
                title={t('confirmCancelTitle')}
                onClose={() => setConfirmCancel(false)}
                footer={(
                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" onClick={() => setConfirmCancel(false)} className="rounded-xl border border-[#E5E3FF] px-5 py-3 text-sm font-bold text-[#1E1B4B]">
                            {t('keepSubscription')}
                        </button>
                        <button type="button" onClick={cancelSubscription} className="rounded-xl bg-[#EF4444] px-5 py-3 text-sm font-bold text-white">
                            {t('confirmCancel')}
                        </button>
                    </div>
                )}
            >
                <p className="text-sm text-[#6B7280]">
                    {t('confirmCancelBody')}
                </p>
            </Modal>
        </AppLayout>
    );
}
