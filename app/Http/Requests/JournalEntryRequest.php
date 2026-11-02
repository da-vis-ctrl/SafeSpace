<?php

namespace App\Http\Requests;

use App\Support\StudentArea;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rules for writing or editing a journal entry.
 * Who OWNS the entry is checked in the controller; this only checks
 * that the person is allowed to keep a journal at all.
 */
class JournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return StudentArea::allows($this->user());
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:20000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.max' => 'Keep the title to 120 characters or fewer.',
            'body.required' => 'Write something before saving. Even a few words is fine.',
            'body.max' => 'This entry is very long. Please split it into two entries (up to 20,000 characters each).',
        ];
    }
}