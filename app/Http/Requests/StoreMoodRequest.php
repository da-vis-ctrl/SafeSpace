<?php

namespace App\Http\Requests;

use App\Support\Moods;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMoodRequest extends FormRequest
{
    /** Staff accounts get "403 Forbidden" before anything is checked or saved. */
    public function authorize(): bool
    {
        return Moods::allowedFor($this->user());
    }

    public function rules(): array
    {
        return [
            'mood' => ['required', 'integer', Rule::in(array_keys(Moods::LEVELS))],
            'feelings' => ['nullable', 'array', 'max:' . count(Moods::FEELINGS)],
            'feelings.*' => ['string', 'distinct', Rule::in(array_keys(Moods::FEELINGS))],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mood.required' => 'Choose the face that is closest to how you feel today.',
            'mood.integer' => 'Choose one of the five faces.',
            'mood.in' => 'Choose one of the five faces.',
            'feelings.*.in' => 'Choose feelings from the list.',
            'feelings.*.distinct' => 'Each feeling can only be picked once.',
            'note.max' => 'Your note can be up to 1,000 characters.',
        ];
    }
}