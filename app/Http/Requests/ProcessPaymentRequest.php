<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', 'in:pro,premium,famille'],
            'cardholder_name' => ['required', 'string', 'max:100'],
            'card_number' => ['required', 'string', 'regex:/^\d{16}$/'],
            'card_expiry' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/'],
            'card_cvc' => ['required', 'string', 'regex:/^\d{3,4}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'card_number.regex' => 'Le numéro de carte doit contenir 16 chiffres.',
            'card_expiry.regex' => 'La date d\'expiration doit être au format MM/AA.',
            'card_cvc.regex' => 'Le code CVC doit contenir 3 ou 4 chiffres.',
        ];
    }
}
