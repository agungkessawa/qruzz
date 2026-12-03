<?php

namespace Database\Factories;

use App\Models\QuizQuestion;
use App\Models\QuizTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<QuizQuestion> */
class QuizQuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quiz_template_id' => QuizTemplate::factory(),
            'position' => 1,
            'prompt' => fake()->sentence().'?',
            'options' => ['A' => 'Laravel', 'B' => 'PHP', 'C' => 'CSS', 'D' => 'HTML'],
            'correct_option' => 'A',
            'duration_seconds' => QuizQuestion::DEFAULT_DURATION_SECONDS,
        ];
    }
}
