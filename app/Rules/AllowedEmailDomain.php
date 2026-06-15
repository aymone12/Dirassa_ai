<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AllowedEmailDomain implements ValidationRule
{
    private const ALLOWED_DOMAINS = [
        'gmail.com',
        'hotmail.com',
        'outlook.com',
        'yahoo.com',
        'live.com',
        'msn.com',
        'icloud.com',
        'yahoo.fr',
        'hotmail.fr',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = strtolower(substr(strrchr((string) $value, '@') ?: '', 1));

        if (! in_array($domain, self::ALLOWED_DOMAINS, true)) {
            $fail('Veuillez utiliser une adresse Gmail, Hotmail, Outlook ou Yahoo.');
        }
    }
}
