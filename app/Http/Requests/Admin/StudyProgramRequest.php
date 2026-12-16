<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class StudyProgramRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'faculty_id' => ['required', 'integer', Rule::exists('faculties', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', Rule::unique('study_programs', 'code')->ignore($this->route('studyProgram'))],
        ];
    }

    public function messages(): array
    {
        return [
            'faculty_id.required' => 'Fakultas wajib dipilih.',
            'faculty_id.exists' => 'Fakultas tidak valid.',
            'name.required' => 'Nama program studi wajib diisi.',
            'code.required' => 'Kode program studi wajib diisi.',
            'code.unique' => 'Kode program studi sudah digunakan.',
        ];
    }
}
