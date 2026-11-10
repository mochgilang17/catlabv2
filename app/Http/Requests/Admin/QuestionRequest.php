<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'question_text' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'explanation' => ['nullable', 'string'],
            'scoring_type' => ['required', Rule::in(['correct', 'weighted'])],
            'is_active' => ['nullable', 'boolean'],

            'options' => ['required', 'array', 'min:2'],
            'options.*.label' => ['required', 'string', 'max:1'],
            'options.*.option_text' => ['required', 'string'],
            'options.*.image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'options.*.weight' => ['nullable', 'integer', 'min:0', 'max:5'],
            'options.*.is_correct' => ['nullable', 'boolean'],

            'correct_label' => ['nullable', 'string', 'max:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('scoring_type') === 'correct') {
                $hasCorrect = collect($this->input('options', []))
                    ->contains(fn ($o) => ! empty($o['is_correct']));
                if (! $hasCorrect) {
                    $validator->errors()->add('correct_label', 'Pilih satu jawaban benar untuk soal pilihan ganda.');
                }
            }
        });
    }
}
