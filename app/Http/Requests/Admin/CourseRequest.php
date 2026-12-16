<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class CourseRequest extends AdminRequest
{
    public const SEMESTERS = ['Ganjil', 'Genap', 'Pendek'];

    public function rules(): array
    {
        $course = $this->route('course');

        return [
            'course_code' => [
                'required', 'string', 'max:20',
                Rule::unique('courses', 'course_code')
                    ->where(fn ($q) => $q->where('semester', $this->input('semester'))
                        ->where('academic_year', $this->input('academic_year')))
                    ->ignore($course),
            ],
            'course_name' => ['required', 'string', 'max:255'],
            // Hanya dosen aktif; dosen saat ini tetap diterima agar mata kuliah arsip bisa diedit.
            'lecturer_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($course) {
                    $q->where('role', 'lecturer')->where(function ($q) use ($course) {
                        $q->where('is_active', true);
                        if ($course) {
                            $q->orWhere('id', $course->lecturer_id);
                        }
                    });
                }),
            ],
            'semester' => ['required', Rule::in(self::SEMESTERS)],
            'academic_year' => [
                'bail', 'required', 'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    [$from, $to] = explode('/', $value) + [null, null];
                    if ((int) $to !== (int) $from + 1) {
                        $fail('Tahun ajaran harus berurutan, misalnya 2026/2027.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_code.required' => 'Kode mata kuliah wajib diisi.',
            'course_code.unique' => 'Mata kuliah dengan kode, semester, dan tahun ajaran ini sudah ada.',
            'course_name.required' => 'Nama mata kuliah wajib diisi.',
            'lecturer_id.required' => 'Dosen pengampu wajib dipilih.',
            'lecturer_id.exists' => 'Dosen pengampu harus dosen yang aktif.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester tidak valid.',
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'academic_year.regex' => 'Format tahun ajaran harus 2026/2027.',
        ];
    }
}
