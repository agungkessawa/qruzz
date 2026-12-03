<?php

namespace App\Models;

use Database\Factories\LiveGameAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question_number', 'selected_option', 'response_time_ms', 'pure_score', 'speed_score'])]
class LiveGameAnswer extends Model
{
    /** @use HasFactory<LiveGameAnswerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'question_number' => 'integer',
            'response_time_ms' => 'integer',
            'pure_score' => 'integer',
            'speed_score' => 'integer',
        ];
    }
}
