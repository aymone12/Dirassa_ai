<?php

namespace App\Services;

use App\Models\FeatureUsageCounter;
use App\Models\User;
use Illuminate\Support\Carbon;

class FeatureUsageService
{
    public function check(User $user, string $feature): array
    {
        $limit = $this->limitFor($user, $feature);
        $periodKey = $this->periodKey($feature);
        $used = FeatureUsageCounter::query()
            ->where('user_id', $user->id)
            ->where('feature', $feature)
            ->where('period_key', $periodKey)
            ->value('used') ?? 0;

        return [
            'feature' => $feature,
            'plan' => $this->effectivePlan($user),
            'period_key' => $periodKey,
            'limit' => $limit,
            'used' => (int) $used,
            'remaining' => $limit === null ? null : max(0, $limit - (int) $used),
            'allowed' => $limit === null || (int) $used < $limit,
        ];
    }

    public function increment(User $user, string $feature): array
    {
        $state = $this->check($user, $feature);

        if (! $state['allowed']) {
            return $state;
        }

        if ($state['limit'] === null) {
            return $state;
        }

        $counter = FeatureUsageCounter::firstOrCreate(
            [
                'user_id' => $user->id,
                'feature' => $feature,
                'period_key' => $state['period_key'],
            ],
            ['used' => 0],
        );
        $counter->increment('used');

        return $this->check($user, $feature);
    }

    public function limitFor(User $user, string $feature): ?int
    {
        return config("subscriptions.plans.{$this->effectivePlan($user)}.limits.{$feature}");
    }

    private function effectivePlan(User $user): string
    {
        $plan = $user->subscription_plan ?: 'free';

        if ($plan === 'free') {
            return 'free';
        }

        if ($user->subscription_status !== 'active') {
            return 'free';
        }

        if ($user->subscription_expires_at && $user->subscription_expires_at->isPast()) {
            return 'free';
        }

        return array_key_exists($plan, config('subscriptions.plans')) ? $plan : 'free';
    }

    private function periodKey(string $feature): string
    {
        if (str_ends_with($feature, '_monthly')) {
            return Carbon::now()->format('Y-m');
        }

        return Carbon::now()->toDateString();
    }
}
