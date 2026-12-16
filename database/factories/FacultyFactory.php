<?php

namespace Database\Factories;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Faculty> */
class FacultyFactory extends Factory
{
    protected $model = Faculty::class;

    public function definition(): array
    {
        return [
            'name' => 'Fakultas '.fake()->unique()->word(),
            'code' => strtoupper(fake()->unique()->bothify('F###??')),
        ];
    }
}
