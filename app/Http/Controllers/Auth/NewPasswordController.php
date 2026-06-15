<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class NewPasswordController extends Controller
{
    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = strtolower($validated['email']);

        if (
            session('password_reset_email') !== $email
            || session('password_reset_verified') !== true
        ) {
            throw ValidationException::withMessages([
                'password' => 'Confirmez d’abord le code reçu par email.',
            ]);
        }

        $user = \App\Models\User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Aucun compte trouvé avec cet email.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->forget([
            'password_reset_email',
            'password_reset_step',
            'password_reset_verified',
        ]);

        event(new PasswordReset($user));

        return redirect()
            ->route('login')
            ->with('status', 'Mot de passe modifié avec succès. Connectez-vous avec votre nouveau mot de passe.');
    }
}
