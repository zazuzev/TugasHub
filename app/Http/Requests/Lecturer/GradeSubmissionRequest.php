<?php

namespace App\Http\Requests\Lecturer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradeSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Diperiksa sebelum validasi agar dosen lain mendapat 403.
        return (bool) $this->user()?->can('grade', $this->route('submission'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('score'))) {
            $this->merge(['score' => trim($this->input('score'))]);
        }
    }

    public function rules(): array
    {
        return [
            'score' => ['required', 'numeric', 'between:0,100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'action' => ['required', Rule::in(['save', 'publish'])],
        ];
    }

    public function messages(): array
    {
        return [
            'score.required' => 'Nilai wajib diisi.',
            'score.numeric' => 'Nilai harus berupa angka.',
            'score.between' => 'Nilai harus antara 0 dan 100.',
            'score.regex' => 'Nilai maksimal dua angka desimal, memakai titik (contoh 87.5).',
            'feedback.max' => 'Feedback maksimal 5.000 karakter.',
            'action.required' => 'Pilih simpan atau terbitkan.',
        ];
    }
}
