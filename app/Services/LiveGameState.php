<?php

namespace App\Services;

use App\Models\LiveGame;
use App\Models\LiveGameParticipant;

class LiveGameState
{
    public function host(LiveGame $game): array
    {
        $state = $this->base($game);
        $participants = $game->participants()
            ->withExists(['answers' => fn ($query) => $query->where('question_number', $game->question_number)])
            ->orderBy('id')->get();

        return [
            ...$state,
            'joined' => $participants->count(),
            'answered' => $participants->where('answers_exists', true)->count(),
            'players' => $participants->map(fn (LiveGameParticipant $participant): array => [
                'id' => $participant->id,
                'name' => $participant->student_name,
                'nim' => $participant->nim,
                'answered' => $participant->answers_exists,
                'released' => $participant->session_token === null,
            ])->all(),
        ];
    }

    public function projector(LiveGame $game): array
    {
        $state = $this->base($game);

        if ($state['phase'] === 'lobby') {
            $state['joined'] = $game->participants()->count();
        }

        if ($game->revealed_at_ms !== null) {
            $state['correct_option'] = $game->questionAt($game->question_number)['correct_option'];
            $state['leaderboard'] = $this->leaderboard($game);
        }

        return $state;
    }

    public function player(LiveGame $game, LiveGameParticipant $participant): array
    {
        $state = $this->base($game);
        $answer = $state['phase'] === 'lobby' ? null : $participant->answers()->where('question_number', $game->question_number)->first();
        $state['answer'] = $answer?->selected_option;

        if ($game->revealed_at_ms !== null) {
            $state['correct_option'] = $game->questionAt($game->question_number)['correct_option'];
            $state['speed_score'] = $participant->speed_score;
        }

        return $state;
    }

    /** @return array{phase: string, server_now: int, starts_at: ?int, ends_at: ?int, question_number: int, question_count: int} */
    private function base(LiveGame $game): array
    {
        $now = now()->getTimestampMs();

        return [
            'phase' => $game->phase($now),
            'server_now' => $now,
            'starts_at' => $game->starts_at_ms,
            'ends_at' => $game->ends_at_ms,
            'question_number' => $game->question_number,
            'question_count' => $game->questionCount(),
        ];
    }

    /** @return list<array{rank: int, name: string, speed_score: int}> */
    private function leaderboard(LiveGame $game): array
    {
        $rank = 0;
        $previousScore = null;

        return $game->participants()->orderByDesc('speed_score')->orderBy('id')->get()
            ->map(function (LiveGameParticipant $participant, int $index) use (&$rank, &$previousScore): array {
                $score = $participant->speed_score;

                if ($score !== $previousScore) {
                    $rank = $index + 1;
                    $previousScore = $score;
                }

                return ['rank' => $rank, 'name' => $participant->publicName(), 'speed_score' => $score];
            })->all();
    }
}
