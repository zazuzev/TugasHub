<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'course_code' => strtoupper(fake()->unique()->bothify('??###')),
            'course_name' => fake()->unique()->words(3, true),
            'lecturer_id' => User::factory()->lecturer(),
            'semester' => 'Ganjil',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ];
    }
}
