<?php

namespace App\Models;

use Database\Factories\LiveGameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'course_class_id', 'quiz_template_id', 'host_id', 'join_code', 'projector_code',
    'active_slot', 'class_label', 'quiz_title', 'state', 'question', 'eligible_students',
    'starts_at_ms', 'ends_at_ms', 'closed_at_ms', 'revealed_at_ms', 'question_number', 'following_questions',
])]
#[Hidden(['question', 'following_questions', 'eligible_students', 'projector_code'])]
class LiveGame extends Model
{
    /** @use HasFactory<LiveGameFactory> */
    use HasFactory;

    public const PLAYER_LIMIT = 35;

    public const START_COUNTDOWN_MS = 5000;

    public function participants(): HasMany
    {
        return $this->hasMany(LiveGameParticipant::class);
    }

    /** @return array{prompt: string, options: array<string, string>, correct_option: string, duration_seconds: int, show_questions?: bool, image_path: ?string, image_alt: ?string}|null */
    public function questionAt(int $number): ?array
    {
        return $number === 1 ? $this->question : ($this->following_questions[$number - 2] ?? null);
    }

    public function questionCount(): int
    {
        return 1 + count($this->following_questions ?? []);
    }

    public function hasFinalResults(): bool
    {
        return $this->state === 'finished' && $this->revealed_at_ms !== null;
    }

    #[Scope]
    protected function completedBy(Builder $query, User $host): void
    {
        $query->where('host_id', $host->id)->where('state', 'finished')->whereNotNull('revealed_at_ms');
    }

    public function showsPlayerQuestion(string $phase): bool
    {
        return ($this->questionAt($this->question_number)['show_questions'] ?? false)
            && in_array($phase, ['question', 'closed', 'revealed'], true);
    }

    public function phase(int $nowMs): string
    {
        if ($this->state !== 'scheduled') {
            return $this->state;
        }

        return match (true) {
            $nowMs < $this->starts_at_ms => 'countdown',
            $nowMs >= $this->ends_at_ms => 'closed',
            default => 'question',
        };
    }

    protected function casts(): array
    {
        return [
            'question' => 'array',
            'following_questions' => 'array',
            'question_number' => 'integer',
            'eligible_students' => 'array',
            'starts_at_ms' => 'integer',
            'ends_at_ms' => 'integer',
            'closed_at_ms' => 'integer',
            'revealed_at_ms' => 'integer',
        ];
    }
}
