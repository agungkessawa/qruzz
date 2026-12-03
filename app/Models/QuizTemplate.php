<?php

namespace App\Models;

use Database\Factories\QuizTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title'])]
class QuizTemplate extends Model
{
    /** @use HasFactory<QuizTemplateFactory> */
    use HasFactory, SoftDeletes;

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class);
    }
}
