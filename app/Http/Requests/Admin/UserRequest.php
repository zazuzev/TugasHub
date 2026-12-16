<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Validation\Rule;

/** Dipakai untuk membuat dan mengubah akun. role hanya bisa ditetapkan saat membuat; is_active tidak pernah diterima. */
class UserRequest extends AdminRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $role = $user ? $user->role : Role::tryFrom((string) $this->input('role'));

        return [
            'role' => $user ? ['prohibited'] : ['required', Rule::enum(Role::class)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => $user
                ? ['nullable', 'string', 'min:8', 'max:72']
                : ['required', 'string', 'min:8', 'max:72'],
            'study_program_id' => ['nullable', 'integer', Rule::exists('study_programs', 'id')],
            'student_number' => $role === Role::Student
                ? ['required', 'string', 'max:30', Rule::unique('users', 'student_number')->ignore($user)]
                : ['prohibited'],
            'lecturer_number' => $role === Role::Lecturer
                ? ['required', 'string', 'max:30', Rule::unique('users', 'lecturer_number')->ignore($user)]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Role wajib dipilih.',
            'role.enum' => 'Role tidak valid.',
            'role.prohibited' => 'Role tidak dapat diubah setelah akun dibuat.',
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'study_program_id.exists' => 'Program studi tidak valid.',
            'student_number.required' => 'NIM wajib diisi untuk mahasiswa.',
            'student_number.unique' => 'NIM sudah digunakan.',
            'student_number.prohibited' => 'NIM hanya untuk mahasiswa.',
            'lecturer_number.required' => 'NIDN wajib diisi untuk dosen.',
            'lecturer_number.unique' => 'NIDN sudah digunakan.',
            'lecturer_number.prohibited' => 'NIDN hanya untuk dosen.',
        ];
    }
}
