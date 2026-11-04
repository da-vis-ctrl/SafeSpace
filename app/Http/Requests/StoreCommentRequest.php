<?php

namespace App\Http\Requests;

use App\Support\StudentArea;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return StudentArea::allows($this->user());
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:2000']];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Write a reply before sending.',
            'body.max' => 'Replies can be up to 2,000 characters.',
        ];
    }
}
