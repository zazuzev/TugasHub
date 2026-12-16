<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StudyProgram> */
class StudyProgramFactory extends Factory
{
    protected $model = StudyProgram::class;

    public function definition(): array
    {
        return [
            'faculty_id' => Faculty::factory(),
            'name' => 'Program Studi '.fake()->unique()->word(),
            'code' => strtoupper(fake()->unique()->bothify('P###??')),
        ];
    }
}
