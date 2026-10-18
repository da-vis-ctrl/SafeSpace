<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone who isn't logged in may try to sign up
    }

    /**
     * SECURITY: only password and consent are read from the form.
     * The alias comes from the session; the role is never accepted from input.
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'accept_terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'accept_terms.accepted' => 'Please read and accept the terms of use and privacy notice to continue.',
        ];
    }
}
