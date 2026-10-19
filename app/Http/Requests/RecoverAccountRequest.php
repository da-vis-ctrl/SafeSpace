<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RecoverAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Checked BEFORE the controller runs, so a weak new password never wastes a code. */
    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'max:40'],
            'recovery_code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.confirmed' => 'The two new passwords do not match.',
        ];
    }
}