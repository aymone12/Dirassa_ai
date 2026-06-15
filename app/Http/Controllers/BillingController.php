<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessPaymentRequest;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $plans = $this->plansForFrontend();

        return Inertia::render('Billing/Index', [
            'plans' => $plans,
            'currentPlan' => $user->subscription_plan ?? 'free',
            'subscriptionExpiresAt' => $user->subscription_expires_at?->toDateString(),
        ]);
    }

    public function checkout(Request $request, string $plan): Response|RedirectResponse
    {
        if (! in_array($plan, ['pro', 'premium', 'famille'], true)) {
            return redirect()->route('billing.index');
        }

        $planConfig = config("subscriptions.plans.{$plan}");

        return Inertia::render('Billing/Checkout', [
            'plan' => [
                'id' => $plan,
                'name' => $planConfig['name'],
                'price' => $planConfig['price'],
                'features' => $planConfig['features'],
            ],
        ]);
    }

    public function process(ProcessPaymentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $plan = $request->validated('plan');
        $planConfig = config("subscriptions.plans.{$plan}");
        $amount = $planConfig['price'];

        $cardNumber = $request->validated('card_number');
        $cardLastFour = substr($cardNumber, -4);

        DB::transaction(function () use ($user, $plan, $amount, $cardLastFour, $request) {
            $payment = Payment::create([
                'user_id' => $user->id,
                'plan' => $plan,
                'amount_mad' => $amount,
                'status' => 'completed',
                'payment_method' => 'card',
                'transaction_id' => 'DIR-'.strtoupper(Str::random(12)),
                'card_last_four' => $cardLastFour,
                'metadata' => [
                    'cardholder_name' => $request->validated('cardholder_name'),
                ],
                'paid_at' => now(),
            ]);

            $user->update([
                'subscription_plan' => $plan,
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addMonth(),
            ]);

            session()->forget('intended_plan');
        });

        return redirect()
            ->route('billing.index')
            ->with('status', "Paiement réussi ! Votre abonnement {$planConfig['name']} est maintenant actif.");
    }

    public function selectFree(Request $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'subscription_plan' => 'free',
            'subscription_status' => 'active',
            'subscription_expires_at' => null,
        ]);

        session()->forget('intended_plan');

        return redirect()->route('dashboard');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function plansForFrontend(): array
    {
        return collect(config('subscriptions.plans'))
            ->map(fn (array $plan) => [
                'id' => $plan['id'],
                'name' => ucfirst($plan['name']),
                'price' => (string) $plan['price'],
                'period' => $plan['price'] > 0 ? 'mois' : 'toujours',
                'features' => $plan['features'],
                'cta' => $plan['cta'] ?? 'Choisir',
                'popular' => $plan['recommended'] ?? false,
            ])
            ->values()
            ->all();
    }
}
