<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de votre email - Dirassa AI</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f7fa;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .header {
            background-color: #10131a;
            padding: 30px 20px;
            text-align: center;
        }
        .header img {
            height: 40px;
            margin-bottom: 10px;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .content {
            padding: 40px 30px;
            color: #333333;
            line-height: 1.6;
        }
        .content h2 {
            color: #10131a;
            font-size: 20px;
            margin-top: 0;
        }
        .code-container {
            background-color: #f8fafc;
            border: 2px dashed #2d8fff;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 30px 0;
        }
        .code {
            font-size: 36px;
            font-weight: bold;
            color: #2d8fff;
            letter-spacing: 5px;
            margin: 0;
        }
        .expiration {
            font-size: 13px;
            color: #6B6B7A;
            text-align: center;
            margin-top: 10px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px;
            text-align: center;
            font-size: 13px;
            color: #8a919f;
            border-top: 1px solid #eef2f6;
        }
        .footer a {
            color: #2d8fff;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            @if (isset($message))
                <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Dirassa AI Logo" width="120" style="height:40px;width:auto;max-width:120px;">
            @else
                <img src="{{ config('app.url') }}/images/logo.png" alt="Dirassa AI Logo" width="120" style="height:40px;width:auto;max-width:120px;">
            @endif
            <h1>Bienvenue sur Dirassa AI</h1>
        </div>
        <div class="content">
            <h2>Bonjour {{ $userName }},</h2>
            <p>Merci d'avoir créé un compte sur <strong>Dirassa AI</strong>. Pour finaliser votre inscription et activer votre compte, veuillez utiliser le code de vérification ci-dessous :</p>
            
            <div class="code-container">
                <p class="code">{{ $code }}</p>
            </div>
            
            <p class="expiration">Ce code expirera dans <strong>15 minutes</strong>.</p>
            
            <p>Si vous n'avez pas créé de compte sur Dirassa AI, vous pouvez ignorer cet email en toute sécurité.</p>
            
            <p>L'équipe Dirassa AI<br>
            <em>Master Your Bac with Intelligence</em></p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Dirassa AI. Tous droits réservés.</p>
            <p><a href="{{ config('app.url') }}">{{ config('app.url') }}</a></p>
        </div>
    </div>
</body>
</html>