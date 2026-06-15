import { Head, Link, useForm } from '@inertiajs/react';
import { CreditCard, Lock, ArrowLeft } from 'lucide-react';
import AppLayout from '../../Components/Layout/AppLayout';

export default function Checkout({ plan }) {
    const { data, setData, post, processing, errors } = useForm({
        plan: plan.id,
        cardholder_name: '',
        card_number: '',
        card_expiry: '',
        card_cvc: '',
    });

    const formatCardNumber = (value) => value.replace(/\D/g, '').slice(0, 16);
    const formatExpiry = (value) => {
        const digits = value.replace(/\D/g, '').slice(0, 4);
        if (digits.length <= 2) return digits;
        return `${digits.slice(0, 2)}/${digits.slice(2)}`;
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('billing.pay'));
    };

    return (
        <AppLayout title="Paiement">
            <Head title={`Paiement ${plan.name} — Dirassa AI`} />

            <div className="mx-auto max-w-3xl space-y-8">
                <Link
                    href={route('billing.index')}
                    className="inline-flex items-center gap-2 text-sm text-[#6B6B7A] hover:text-white transition-colors"
                >
                    <ArrowLeft size={16} />
                    Retour aux abonnements
                </Link>

                <div className="grid grid-cols-1 gap-8 lg:grid-cols-5">
                    <div className="lg:col-span-2 rounded-2xl border border-white/6 bg-[#16161F] p-6">
                        <p className="text-xs uppercase tracking-widest text-[#6B6B7A]">récapitulatif</p>
                        <h2 className="mt-2 text-2xl font-bold text-white capitalize">{plan.name}</h2>
                        <div className="mt-4 flex items-baseline gap-2">
                            <span className="text-4xl font-bold text-white">{plan.price}</span>
                            <span className="text-[#6B6B7A]">MAD / mois</span>
                        </div>
                        <ul className="mt-6 space-y-3">
                            {plan.features.map((feature) => (
                                <li key={feature} className="text-sm text-[#F0EEE8] capitalize">
                                    • {feature}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="lg:col-span-3 rounded-2xl border border-white/6 bg-[#16161F] p-6">
                        <div className="mb-6 flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#2D8FFF]/10">
                                <CreditCard size={20} className="text-[#2D8FFF]" />
                            </div>
                            <div>
                                <h3 className="font-bold text-white">Paiement sécurisé</h3>
                                <p className="text-xs text-[#6B6B7A]">Carte bancaire · Paiement en MAD</p>
                            </div>
                        </div>

                        <form onSubmit={handleSubmit} className="space-y-5">
                            <div>
                                <label className="mb-1.5 block text-sm text-[#6B6B7A]">Nom sur la carte</label>
                                <input
                                    type="text"
                                    value={data.cardholder_name}
                                    onChange={(e) => setData('cardholder_name', e.target.value)}
                                    className="w-full rounded-xl border border-white/10 bg-[#0A0A0F] px-4 py-3 text-white outline-none focus:border-[#2D8FFF]"
                                    placeholder="Ayman El Badri"
                                />
                                {errors.cardholder_name && <p className="mt-1 text-xs text-red-400">{errors.cardholder_name}</p>}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-sm text-[#6B6B7A]">Numéro de carte</label>
                                <input
                                    type="text"
                                    inputMode="numeric"
                                    value={data.card_number}
                                    onChange={(e) => setData('card_number', formatCardNumber(e.target.value))}
                                    className="w-full rounded-xl border border-white/10 bg-[#0A0A0F] px-4 py-3 text-white outline-none focus:border-[#2D8FFF]"
                                    placeholder="4242 4242 4242 4242"
                                />
                                {errors.card_number && <p className="mt-1 text-xs text-red-400">{errors.card_number}</p>}
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <label className="mb-1.5 block text-sm text-[#6B6B7A]">Expiration</label>
                                    <input
                                        type="text"
                                        value={data.card_expiry}
                                        onChange={(e) => setData('card_expiry', formatExpiry(e.target.value))}
                                        className="w-full rounded-xl border border-white/10 bg-[#0A0A0F] px-4 py-3 text-white outline-none focus:border-[#2D8FFF]"
                                        placeholder="MM/AA"
                                    />
                                    {errors.card_expiry && <p className="mt-1 text-xs text-red-400">{errors.card_expiry}</p>}
                                </div>
                                <div>
                                    <label className="mb-1.5 block text-sm text-[#6B6B7A]">CVC</label>
                                    <input
                                        type="text"
                                        inputMode="numeric"
                                        value={data.card_cvc}
                                        onChange={(e) => setData('card_cvc', e.target.value.replace(/\D/g, '').slice(0, 4))}
                                        className="w-full rounded-xl border border-white/10 bg-[#0A0A0F] px-4 py-3 text-white outline-none focus:border-[#2D8FFF]"
                                        placeholder="123"
                                    />
                                    {errors.card_cvc && <p className="mt-1 text-xs text-red-400">{errors.card_cvc}</p>}
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="flex w-full items-center justify-center gap-2 rounded-xl bg-[#2D8FFF] py-4 text-sm font-bold text-white transition-colors hover:brightness-110 disabled:opacity-60"
                            >
                                <Lock size={16} />
                                {processing ? 'Traitement...' : `Payer ${plan.price} MAD`}
                            </button>
                        </form>

                        <p className="mt-4 text-center text-xs text-[#6B6B7A]">
                            Paiement chiffré · Annulation à tout moment
                        </p>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
