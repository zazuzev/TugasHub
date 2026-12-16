<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class FacultyRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('faculties', 'code')->ignore($this->route('faculty'))],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama fakultas wajib diisi.',
            'code.required' => 'Kode fakultas wajib diisi.',
            'code.unique' => 'Kode fakultas sudah digunakan.',
        ];
    }
}
