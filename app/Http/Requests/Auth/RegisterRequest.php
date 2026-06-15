<?php

namespace App\Http\Requests\Auth;

use App\Rules\AllowedEmailDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc,dns', 'max:191', 'unique:users,email', new AllowedEmailDomain],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->max(64)->mixedCase()->numbers()->symbols()->uncompromised(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.min' => 'Le mot de passe doit contenir 8+ caractères, une majuscule, un chiffre et un symbole.',
            'password.mixed' => 'Le mot de passe doit contenir 8+ caractères, une majuscule, un chiffre et un symbole.',
            'password.numbers' => 'Le mot de passe doit contenir 8+ caractères, une majuscule, un chiffre et un symbole.',
            'password.symbols' => 'Le mot de passe doit contenir 8+ caractères, une majuscule, un chiffre et un symbole.',
            'password.uncompromised' => 'Ce mot de passe est trop courant. Veuillez en choisir un autre.',
        ];
    }
}
