<?php

namespace App\Http\Requests\Student;

use App\Models\Assignment;
use App\Services\SubmissionFileInspector;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->is_active && $user->can('view', $this->route('assignment'));
    }

    public function rules(): array
    {
        /** @var Assignment $assignment */
        $assignment = $this->route('assignment');
        $allowed = array_values(array_intersect($assignment->allowed_extensions, Assignment::DEFAULT_EXTENSIONS));
        $inspector = app(SubmissionFileInspector::class);

        return [
            'file' => [
                'bail', 'required', 'file', 'max:'.$assignment->max_file_size_kb,
                function (string $attribute, mixed $value, Closure $fail) use ($allowed, $inspector) {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $extension = $inspector->extensionOf($value);
                    if (! in_array($extension, $allowed, true)) {
                        $fail('Format .'.($extension ?: '?').' tidak diizinkan. Format yang diizinkan: '
                            .collect($allowed)->map(fn ($e) => '.'.$e)->implode(', ').'.');

                        return;
                    }
                    if (! $inspector->matchesContent($value, $extension)) {
                        $fail('Isi file tidak sesuai dengan ekstensinya atau file rusak.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        $kb = $this->route('assignment')->max_file_size_kb;
        $limit = $kb >= 1024 ? number_format($kb / 1024, 0).' MB' : $kb.' KB';

        return [
            'file.required' => 'Pilih file yang akan dikumpulkan.',
            'file.file' => 'File tidak valid.',
            'file.uploaded' => 'Unggahan gagal. Ukuran file mungkin melebihi batas server.',
            'file.max' => "Ukuran file melebihi batas {$limit}.",
        ];
    }
}
