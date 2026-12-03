<?php

namespace App\Models;

use Database\Factories\QuizQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['position', 'prompt', 'options', 'correct_option', 'duration_seconds', 'image_path', 'image_alt'])]
class QuizQuestion extends Model
{
    /** @use HasFactory<QuizQuestionFactory> */
    use HasFactory;

    public const OPTIONS = ['A', 'B', 'C', 'D'];

    public const DEFAULT_DURATION_SECONDS = 20;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'options' => 'array',
            'duration_seconds' => 'integer',
        ];
    }
}
