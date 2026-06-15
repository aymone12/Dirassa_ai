import { Head, router, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import AppLayout from '../../Components/Layout/AppLayout';

export default function BillingIndex({ plans, currentPlan, subscriptionExpiresAt }) {
    const { flash } = usePage().props;
    const status = flash?.status;
    const handlePlanSelect = (plan) => {
        if (plan.id === currentPlan) return;

        if (plan.id === 'free') {
            router.post(route('billing.free'));
            return;
        }

        router.visit(route('billing.checkout', plan.id));
    };

    return (
        <AppLayout title="Abonnement">
            <Head title="Abonnement — Dirassa AI" />

            <div className="mx-auto max-w-4xl space-y-8">
                <div className="text-center">
                    <h2 className="text-2xl font-bold text-white">Choisir ton abonnement</h2>
                    <p className="mt-1 text-sm text-[#6B6B7A]">
                        Prépare ton Bac avec le plan adapté à tes besoins
                    </p>
                    {status && (
                        <p className="mt-3 rounded-xl border border-[#22C55E]/30 bg-[#22C55E]/10 px-4 py-2 text-sm text-[#22C55E]">
                            {status}
                        </p>
                    )}
                    {currentPlan !== 'free' && subscriptionExpiresAt && (
                        <p className="mt-2 text-xs text-[#6B6B7A]">
                            Plan actuel : <span className="capitalize text-white">{currentPlan}</span> · expire le {subscriptionExpiresAt}
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
                    {plans.map((plan) => {
                        const isCurrent = plan.id === currentPlan;

                        return (
                            <div
                                key={plan.id}
                                className={`relative flex flex-col rounded-2xl border p-6 ${
                                    plan.id === 'famille'
                                        ? 'border-[#8B5CF6] bg-[#8B5CF6]/10'
                                        : plan.popular
                                        ? 'border-[#2D8FFF] bg-[#2D8FFF]/5'
                                        : 'border-white/6 bg-[#16161F]'
                                }`}
                            >
                                {plan.id === 'famille' && (
                                    <div className="absolute -top-3 left-1/2 -translate-x-1/2">
                                        <span className="rounded-full bg-[#8B5CF6] px-3 py-0.5 text-xs font-bold text-white">
                                            Suivi parent
                                        </span>
                                    </div>
                                )}
                                {plan.popular && (
                                    <div className="absolute -top-3 left-1/2 -translate-x-1/2">
                                        <span className="rounded-full bg-[#2D8FFF] px-3 py-0.5 text-xs font-bold text-white">
                                            Recommandé
                                        </span>
                                    </div>
                                )}

                                <div className="mb-5">
                                    <h3 className="text-lg font-bold text-white capitalize">{plan.name}</h3>
                                    <div className="mt-1 flex items-baseline gap-1">
                                        <span className="text-3xl font-bold text-white">{plan.price}</span>
                                        <span className="text-[#6B6B7A]">MAD/{plan.period}</span>
                                    </div>
                                </div>

                                <ul className="mb-6 flex-1 space-y-3">
                                    {plan.features.map((f) => (
                                        <li key={f} className="flex items-start gap-2 text-sm text-[#F0EEE8] capitalize">
                                            <Check size={14} className="mt-0.5 shrink-0 text-[#22C55E]" />
                                            {f}
                                        </li>
                                    ))}
                                </ul>

                                <button
                                    onClick={() => handlePlanSelect(plan)}
                                    disabled={isCurrent}
                                    className={`w-full rounded-xl py-3 text-sm font-bold transition-colors disabled:cursor-default ${
                                        isCurrent
                                            ? 'border border-white/10 text-[#6B6B7A]'
                                            : plan.id === 'famille'
                                            ? 'bg-[#8B5CF6] text-white hover:brightness-110'
                                            : plan.popular
                                            ? 'bg-[#2D8FFF] text-white hover:brightness-110'
                                            : 'border border-[#2D8FFF] text-[#2D8FFF] hover:bg-[#2D8FFF] hover:text-white'
                                    }`}
                                >
                                    {isCurrent ? 'Plan actuel' : plan.cta}
                                </button>
                            </div>
                        );
                    })}
                </div>

                <p className="text-center text-xs text-[#6B6B7A]">
                    Paiement sécurisé · Annulation à tout moment · Prix en dirhams marocains (MAD)
                </p>
            </div>
        </AppLayout>
    );
}
