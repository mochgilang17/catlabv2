<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StartTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isUser();
    }

    public function rules(): array
    {
        return [
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'question_count' => ['nullable', 'integer', 'min:5', 'max:110'],
        ];
    }
}
