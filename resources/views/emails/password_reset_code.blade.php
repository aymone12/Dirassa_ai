<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code de réinitialisation - Dirassa AI</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f7fa; font-family: Arial, sans-serif; color: #10131a; }
        .container { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 14px; overflow: hidden; box-shadow: 0 8px 24px rgba(16, 19, 26, 0.08); }
        .header { background: #10131a; padding: 30px 20px; text-align: center; }
        .header img { height: 40px; width: auto; margin-bottom: 12px; }
        .header h1 { margin: 0; color: #ffffff; font-size: 23px; }
        .content { padding: 36px 30px; line-height: 1.6; }
        .code-box { margin: 28px 0; padding: 20px; border: 2px dashed #5979ef; border-radius: 10px; background: #f8faff; text-align: center; }
        .code { display: inline-block; padding: 8px 14px; background: #5979ef; color: #ffffff; font-size: 34px; font-weight: 800; letter-spacing: 8px; border-radius: 6px; }
        .button { display: inline-block; margin: 10px auto 24px; padding: 12px 18px; background: #5979ef; color: #ffffff !important; border-radius: 10px; text-decoration: none; font-weight: 700; }
        .muted { color: #6b7280; font-size: 13px; text-align: center; }
        .footer { padding: 20px; background: #f8fafc; border-top: 1px solid #eef2f6; color: #8a919f; text-align: center; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            @if (isset($message))
                <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Dirassa AI Logo">
            @else
                <img src="{{ config('app.url') }}/images/logo.png" alt="Dirassa AI Logo">
            @endif
            <h1>Réinitialisation du mot de passe</h1>
        </div>

        <div class="content">
            <h2>Bonjour {{ $userName }},</h2>
            <p>Nous avons reçu une demande de réinitialisation du mot de passe de votre compte <strong>Dirassa AI</strong>.</p>
            <p>Utilisez ce code dans la page de réinitialisation :</p>

            <div class="code-box">
                <span class="code">{{ $code }}</span>
            </div>

            <p class="muted">Ce code expire dans <strong>15 minutes</strong>.</p>
            <p style="text-align: center;">
                <a class="button" href="{{ route('password.request') }}">Ouvrir la page de réinitialisation</a>
            </p>
            <p>Si vous n'avez pas demandé cette action, ignorez cet email. Votre mot de passe actuel restera inchangé.</p>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} Dirassa AI. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
