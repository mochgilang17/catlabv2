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
            'exam_set_id' => ['required', 'integer', 'exists:exam_sets,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'exam_set_id.required' => 'Silakan pilih paket soal terlebih dahulu.',
            'exam_set_id.exists' => 'Paket soal yang dipilih tidak valid.',
        ];
    }
}
