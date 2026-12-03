<?php

namespace Database\Factories;

use App\Models\LiveGameAnswer;
use App\Models\LiveGameParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LiveGameAnswer> */
class LiveGameAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'live_game_participant_id' => LiveGameParticipant::factory(),
            'question_number' => 1,
            'selected_option' => 'A',
            'response_time_ms' => 5000,
            'pure_score' => 1,
            'speed_score' => 175,
        ];
    }
}
