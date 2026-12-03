<?php

namespace Database\Factories;

use App\Models\QuizTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizTemplate> */
class QuizTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'created_by' => User::factory()->admin(),
        ];
    }
}
