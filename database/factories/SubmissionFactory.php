<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Submission> */
class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    public function definition(): array
    {
        $name = Str::uuid().'.pdf';

        return [
            'assignment_id' => Assignment::factory()->published(),
            'student_id' => User::factory()->student(),
            'stored_filename' => $name,
            'original_filename' => 'tugas.pdf',
            'file_path' => 'submissions/'.$name,
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'submitted_at' => now(),
            'is_late' => false,
        ];
    }

    public function graded(bool $published = true): static
    {
        return $this->state(fn () => [
            'score' => 85,
            'feedback' => 'Baik.',
            'graded_at' => now(),
            'grade_published_at' => $published ? now() : null,
        ]);
    }
}
