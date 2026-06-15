<?php

namespace App\Http\Middleware;

use App\Models\StudentNotification;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    ...$request->user()->toArray(),
                    'roles' => $request->user()->getRoleNames(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name'),
                    'subscription_plan' => $request->user()->subscription_plan ?? 'free',
                    'subscription_status' => $request->user()->subscription_status ?? 'active',
                    'subscription_expires_at' => $request->user()->subscription_expires_at?->toDateString(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success') ?? $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'locale' => [
                'current' => $locale,
                'direction' => $locale === 'ar' ? 'rtl' : 'ltr',
                'available' => [
                    ['code' => 'fr', 'label' => 'Français', 'short' => 'FR'],
                    ['code' => 'ar', 'label' => 'العربية', 'short' => 'AR'],
                    ['code' => 'en', 'label' => 'English', 'short' => 'EN'],
                ],
            ],
            'unread_notifications_count' => fn () => $request->user()?->student
                ? StudentNotification::query()
                    ->where('student_id', $request->user()->student->id)
                    ->whereNull('read_at')
                    ->count()
                : 0,
            'subscriptionPlans' => collect(config('subscriptions.plans'))->values(),
        ];
    }
}
