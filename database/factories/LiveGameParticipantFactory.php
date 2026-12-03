<?php

namespace Database\Factories;

use App\Models\LiveGame;
use App\Models\LiveGameParticipant;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<LiveGameParticipant> */
class LiveGameParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'live_game_id' => LiveGame::factory(),
            'student_id' => Student::factory(),
            'student_name' => fake()->name(),
            'nim' => fake()->numerify('00########'),
            'session_token' => hash('sha256', Str::random(48)),
        ];
    }
}
