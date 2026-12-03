<?php

namespace Database\Factories;

use App\Models\CourseClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourseClass> */
class CourseClassFactory extends Factory
{
    public function definition(): array
    {
        $section = fake()->randomLetter();

        return [
            'class_code' => fake()->unique()->numerify('2026/1/DEMO-####-').strtoupper($section),
            'course_name' => 'Mata Kuliah '.fake()->word(),
            'section' => strtoupper($section),
            'lecturer_name' => fake()->name(),
        ];
    }
}
