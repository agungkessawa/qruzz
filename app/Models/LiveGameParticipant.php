<?php

namespace App\Models;

use Database\Factories\LiveGameParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['student_id', 'student_name', 'nim', 'session_token', 'pure_score', 'speed_score'])]
#[Hidden(['session_token', 'nim', 'pure_score', 'speed_score'])]
class LiveGameParticipant extends Model
{
    /** @use HasFactory<LiveGameParticipantFactory> */
    use HasFactory;

    public function answers(): HasMany
    {
        return $this->hasMany(LiveGameAnswer::class);
    }

    public function publicName(): string
    {
        return Str::before(Str::squish($this->student_name), ' ').' #'.$this->id;
    }

    protected function casts(): array
    {
        return ['pure_score' => 'integer', 'speed_score' => 'integer'];
    }
}
