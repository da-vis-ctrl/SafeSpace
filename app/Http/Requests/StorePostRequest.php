<?php

namespace App\Http\Requests;

use App\Support\StudentArea;
use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    /** Only students and peer supporters write in rooms. */
    public function authorize(): bool
    {
        return StudentArea::allows($this->user());
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Give your post a short title.',
            'title.max' => 'Keep the title to 150 characters or fewer.',
            'body.required' => 'Write something before posting.',
            'body.max' => 'Posts can be up to 5,000 characters.',
        ];
    }
}
