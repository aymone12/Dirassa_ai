<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next, string $plan): Response
    {
        $user = $request->user();

        abort_unless($user, 401);

        if (! $user->hasActiveSubscription($plan)) {
            if ($request->expectsJson()) {
                abort(403, 'Cette fonctionnalité nécessite le plan Famille.');
            }

            return redirect()
                ->route('billing.index')
                ->with('status', 'Le tableau de bord parent nécessite le plan Famille.');
        }

        return $next($request);
    }
}
