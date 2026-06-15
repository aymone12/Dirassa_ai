<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbonnementController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $plan = $user->subscription_plan ?? 'gratuit';

        return Inertia::render('App/Abonnement', [
            'current_plan' => match ($plan) {
                'free' => 'gratuit',
                'pro' => 'premium',
                default => $plan,
            },
            'subscription_status' => $user->subscription_status ?? 'inactive',
            'subscription_expires_at' => $user->subscription_expires_at,
        ]);
    }

    public function upgrade(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'in:premium,famille'],
        ]);

        $request->user()->update([
            'subscription_plan' => $validated['plan'],
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addDays(30),
        ]);

        return back()->with('success', 'Abonnement mis à jour avec succès !');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->user()->update([
            'subscription_status' => 'cancelled',
        ]);

        return back()->with('success', 'Abonnement annulé.');
    }
}
