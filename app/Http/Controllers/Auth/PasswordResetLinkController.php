<?php

namespace App\Http\Controllers\Auth;

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
            'step' => session('password_reset_step', 'email'),
            'email' => session('password_reset_email'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $user = User::where('email', $email)->first();

        if ($user) {
            $code = sprintf('%06d', random_int(0, 999999));

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($code),
                    'created_at' => now(),
                ],
            );

            Mail::to($email)->send(new PasswordResetCodeMail($code, $user->name));
        }

        session([
            'password_reset_email' => $email,
            'password_reset_step' => 'code',
            'password_reset_verified' => false,
        ]);

        return back()->with('status', 'Si ce compte existe, un code de réinitialisation a été envoyé dans votre boîte email.');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $email = strtolower($validated['email']);
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($validated['code'], $record->token)) {
            throw ValidationException::withMessages([
                'code' => 'Le code de réinitialisation est incorrect.',
            ]);
        }

        if (now()->diffInMinutes($record->created_at) > 15) {
            throw ValidationException::withMessages([
                'code' => 'Le code a expiré. Demandez un nouveau code.',
            ]);
        }

        session([
            'password_reset_email' => $email,
            'password_reset_step' => 'password',
            'password_reset_verified' => true,
        ]);

        return back()->with('status', 'Code confirmé. Vous pouvez créer un nouveau mot de passe.');
    }
}
