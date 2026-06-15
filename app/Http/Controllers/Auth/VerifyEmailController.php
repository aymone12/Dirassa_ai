<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->redirectAfterVerification();
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return $this->redirectAfterVerification();
    }

    /**
     * Verify the 6-digit code.
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->redirectAfterVerification();
        }

        if (!$user->verification_code || !$user->verification_code_expires_at) {
            throw ValidationException::withMessages([
                'code' => 'Aucun code de vérification n\'a été généré pour ce compte.',
            ]);
        }

        if (now()->greaterThan($user->verification_code_expires_at)) {
            throw ValidationException::withMessages([
                'code' => 'Le code de vérification a expiré. Veuillez en demander un nouveau.',
            ]);
        }

        if (!Hash::check($request->code, $user->verification_code)) {
            throw ValidationException::withMessages([
                'code' => 'Le code de vérification est incorrect.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            $user->update([
                'verification_code' => null,
                'verification_code_expires_at' => null,
            ]);
            event(new Verified($user));
        }

        return $this->redirectAfterVerification('Votre email a été vérifié avec succès.');
    }

    private function redirectAfterVerification(?string $message = null): RedirectResponse
    {
        $intendedPlan = session('intended_plan');

        if (in_array($intendedPlan, ['pro', 'premium'], true)) {
            return redirect()->route('billing.checkout', $intendedPlan)
                ->with('status', $message ?? 'Votre email a été vérifié. Finalisez votre abonnement.');
        }

        return redirect()
            ->intended(route('dashboard', absolute: false).'?verified=1')
            ->with('status', $message);
    }
}
