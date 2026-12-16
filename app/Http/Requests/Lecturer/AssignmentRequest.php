<?php

namespace App\Http\Requests\Lecturer;

use App\Enums\Role;
use App\Models\Assignment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AssignmentRequest extends FormRequest
{
    public const FORMAT = '!Y-m-d\TH:i';

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->is_active || ! $user->hasRole(Role::Lecturer)) {
            return false;
        }

        // Kepemilikan diperiksa sebelum validasi, agar dosen lain mendapat 403 (bukan pesan validasi).
        $assignment = $this->route('assignment');

        return $assignment ? $user->can('manage', $assignment) : true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['allow_resubmission' => $this->boolean('allow_resubmission')]);
    }

    public function rules(): array
    {
        $assignment = $this->route('assignment');
        $user = $this->user();

        return [
            // Mata kuliah hanya ditetapkan saat membuat; harus milik dosen ini dan aktif.
            'course_id' => $assignment
                ? ['prohibited']
                : ['required', 'integer', Rule::exists('courses', 'id')
                    ->where(fn ($q) => $q->where('lecturer_id', $user->id)->where('is_active', true))],
            'action' => $assignment ? ['prohibited'] : ['required', Rule::in(['draft', 'publish'])],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'available_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'deadline' => ['bail', 'required', 'date_format:Y-m-d\TH:i', $this->deadlineRule($assignment)],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'allowed_extensions' => ['required', 'array', 'min:1'],
            'allowed_extensions.*' => ['string', Rule::in(Assignment::DEFAULT_EXTENSIONS)],
            'allow_resubmission' => ['boolean'],
        ];
    }

    private function deadlineRule(?Assignment $assignment): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($assignment) {
            $deadline = Carbon::createFromFormat(self::FORMAT, $value, config('app.timezone'));
            $unchanged = $assignment && $assignment->deadline->format('Y-m-d\TH:i') === $value;

            if (! $unchanged && $deadline->lte(now())) {
                $fail('Deadline harus setelah waktu sekarang.');

                return;
            }

            if ($deadline->gt(now()->addYears(2))) {
                $fail('Deadline terlalu jauh. Maksimal 2 tahun dari sekarang.');

                return;
            }

            $start = $this->input('available_at');
            if ($start) {
                try {
                    $startAt = Carbon::createFromFormat(self::FORMAT, $start, config('app.timezone'));
                } catch (\Throwable) {
                    return; // format tanggal mulai dilaporkan oleh aturannya sendiri
                }
                if ($deadline->lte($startAt)) {
                    $fail('Deadline harus setelah tanggal mulai.');
                }
            }
        };
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'course_id.exists' => 'Mata kuliah harus milik Anda dan masih aktif.',
            'course_id.prohibited' => 'Mata kuliah tidak dapat diubah setelah tugas dibuat.',
            'action.required' => 'Pilih simpan sebagai draf atau terbitkan.',
            'title.required' => 'Judul tugas wajib diisi.',
            'description.required' => 'Instruksi tugas wajib diisi.',
            'description.max' => 'Instruksi maksimal 10.000 karakter.',
            'available_at.date_format' => 'Format tanggal mulai tidak valid.',
            'deadline.required' => 'Deadline wajib diisi.',
            'deadline.date_format' => 'Format deadline tidak valid.',
            'max_file_size_mb.required' => 'Ukuran file maksimal wajib diisi.',
            'max_file_size_mb.min' => 'Ukuran file minimal 1 MB.',
            'max_file_size_mb.max' => 'Ukuran file maksimal 20 MB.',
            'allowed_extensions.required' => 'Pilih minimal satu format file.',
            'allowed_extensions.min' => 'Pilih minimal satu format file.',
            'allowed_extensions.*.in' => 'Format file tidak diizinkan.',
        ];
    }
}
