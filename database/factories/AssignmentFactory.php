<?php

namespace Database\Factories;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Assignment> */
class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'lecturer_id' => fn (array $attributes) => Course::findOrFail($attributes['course_id'])->lecturer_id,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'deadline' => now()->addWeek(),
            'status' => AssignmentStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => AssignmentStatus::Published]);
    }
}
