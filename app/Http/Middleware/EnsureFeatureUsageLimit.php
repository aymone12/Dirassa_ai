<?php

namespace App\Http\Middleware;

use App\Services\FeatureUsageService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureUsageLimit
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $usage = app(FeatureUsageService::class)->check($user, $feature);

        if (! $usage['allowed']) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return redirect()
                    ->route('billing.index')
                    ->with('error', $this->message($feature, $usage));
            }

            return response()->json([
                'success' => false,
                'message' => $this->message($feature, $usage),
                'usage' => $usage,
                'upgrade_url' => route('billing.index'),
            ], 429);
        }

        $response = $next($request);

        if ($response->isSuccessful()) {
            $usage = app(FeatureUsageService::class)->increment($user, $feature);
            $response->headers->set('X-Dirassa-Usage-Feature', $feature);
            $response->headers->set('X-Dirassa-Usage-Used', (string) $usage['used']);
            $response->headers->set('X-Dirassa-Usage-Limit', $usage['limit'] === null ? 'unlimited' : (string) $usage['limit']);
        }

        return $response;
    }

    private function message(string $feature, array $usage): string
    {
        return match ($feature) {
            'planner_youtube_daily' => "Limite quotidienne de vidéos planner atteinte pour le plan {$usage['plan']}. Réessayez demain ou passez à Pro.",
            'planner_quiz_daily' => "Limite quotidienne de quiz planner atteinte pour le plan {$usage['plan']}. Réessayez demain ou passez à Pro.",
            'exam_attempts_monthly' => "Limite de tentatives d'examen atteinte pour le plan {$usage['plan']}. Passez à Pro pour continuer.",
            default => "Limite d'utilisation atteinte pour le plan {$usage['plan']}.",
        };
    }
}
