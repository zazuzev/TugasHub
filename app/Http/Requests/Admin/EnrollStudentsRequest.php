<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class EnrollStudentsRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1', 'max:200'],
            'student_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'student')->where('is_active', true)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'student_ids.required' => 'Pilih minimal satu mahasiswa.',
            'student_ids.min' => 'Pilih minimal satu mahasiswa.',
            'student_ids.*.exists' => 'Hanya mahasiswa aktif yang dapat didaftarkan.',
        ];
    }
}
