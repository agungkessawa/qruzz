<?php

namespace Database\Factories;

use App\Models\CourseClass;
use App\Models\LiveGame;
use App\Models\QuizTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<LiveGame> */
class LiveGameFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_class_id' => CourseClass::factory(),
            'quiz_template_id' => QuizTemplate::factory(),
            'host_id' => User::factory()->admin(),
            'join_code' => (string) Str::ulid(),
            'projector_code' => Str::random(32),
            'active_slot' => 1,
            'class_label' => 'Pemrograman Web · Kelas Demo',
            'quiz_title' => 'Kuis Demo',
            'state' => 'lobby',
            'question' => [
                'prompt' => 'Bagaimana cara menampilkan teks di PHP?',
                'options' => ['A' => 'echo', 'B' => 'foreach', 'C' => 'return', 'D' => 'match'],
                'correct_option' => 'A',
                'duration_seconds' => 20,
                'image_path' => null,
                'image_alt' => null,
            ],
            'eligible_students' => [],
        ];
    }
}
