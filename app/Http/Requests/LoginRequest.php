<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone who isn't logged in may try to log in
    }

    public function rules(): array
    {
        return [
            'alias' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}