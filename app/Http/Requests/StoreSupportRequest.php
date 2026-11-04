<?php

namespace App\Http\Requests;

use App\Support\StudentArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return StudentArea::allows($this->user());
    }

    public function rules(): array
    {
        return [
            'topic' => ['required', Rule::in(array_keys(config('safespace.support_request.topics')))],
            'preferred_mode' => ['required', Rule::in(array_keys(config('safespace.support_request.modes')))],
            'message' => ['required', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'topic.required' => 'Choose what you would like to talk about.',
            'topic.in' => 'Choose one of the topics.',
            'preferred_mode.required' => 'Choose how you would like to talk.',
            'preferred_mode.in' => 'Choose one of the ways to talk.',
            'message.required' => 'Tell the counsellor a little about what is going on. A sentence or two is enough.',
            'message.max' => 'Please keep this to 3,000 characters. You can say more once you are talking.',
        ];
    }
}
