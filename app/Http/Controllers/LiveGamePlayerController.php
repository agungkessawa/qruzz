<?php

namespace App\Http\Controllers;

use App\Models\LiveGame;
use App\Models\LiveGameParticipant;
use App\Models\QuizQuestion;
use App\Services\LiveGamePlay;
use App\Services\LiveGameState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LiveGamePlayerController extends Controller
{
    public function joinPage(Request $request, LiveGame $game): Response|RedirectResponse
    {
        if ($this->participant($request, $game) !== null) {
            return to_route('live-games.player.show', $game->join_code);
        }

        return response()->view('live-games.join', [
            'game' => $game,
            'joinable' => $game->state === 'lobby' ||
                ($game->state !== 'finished' && $game->participants()->whereNull('session_token')->exists()),
        ])->header('Cache-Control', 'no-store');
    }

    public function join(Request $request, LiveGame $game, LiveGamePlay $play): RedirectResponse
    {
        if ($this->participant($request, $game) === null) {
            $data = $request->validate(
                ['nim' => ['required', 'string', 'regex:/\A[0-9]{1,32}\z/']],
                ['nim.*' => 'Masukkan NIM menggunakan angka.'],
            );

            $participant = $play->join($game, $data['nim']);
            $request->session()->regenerate();
            $request->session()->put('live_player', ['game_id' => $game->id, ...$participant]);
        }

        return to_route('live-games.player.show', $game->join_code);
    }

    public function show(Request $request, LiveGame $game, LiveGameState $state): Response|RedirectResponse
    {
        $participant = $this->participant($request, $game);

        if ($participant === null) {
            return to_route('live-games.join', $game->join_code);
        }

        return response()->view('live-games.player', [
            'game' => $game,
            'playerName' => $participant->publicName(),
            'state' => $state->player($game, $participant),
        ])->header('Cache-Control', 'no-store');
    }

    public function state(Request $request, LiveGame $game, LiveGameState $state): JsonResponse
    {
        $participant = $this->participant($request, $game);
        abort_if($participant === null, 404);

        $payload = $state->player($game, $participant);
        if ($game->showsPlayerQuestion($payload['phase']) && $request->integer('known_question') !== $game->question_number) {
            $payload['question_html'] = view('live-games.question', [
                'game' => $game,
                'question' => $game->questionAt($game->question_number),
                'forPlayer' => true,
            ])->render();
        }

        return response()->json($payload, headers: ['Cache-Control' => 'no-store']);
    }

    public function image(Request $request, LiveGame $game): StreamedResponse
    {
        abort_unless($this->participant($request, $game) !== null
            && $game->showsPlayerQuestion($game->phase(now()->getTimestampMs()))
            && $request->integer('question') === $game->question_number, 404);

        $path = $game->questionAt($game->question_number)['image_path'] ?? null;
        $disk = Storage::disk('local');
        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function answer(Request $request, LiveGame $game, LiveGamePlay $play): JsonResponse|RedirectResponse
    {
        $receivedAt = now()->getTimestampMs();
        $participant = $this->participant($request, $game);
        abort_if($participant === null, 404);
        $data = $request->validate(
            [
                'choice' => ['required', 'string', Rule::in(QuizQuestion::OPTIONS)],
                'question_number' => [Rule::requiredIf($game->questionCount() > 1), 'integer', 'min:1'],
            ],
            [
                'choice.*' => 'Pilih jawaban A, B, C, atau D.',
                'question_number.*' => 'Pertanyaan tidak valid. Muat ulang halaman.',
            ],
        );
        $answer = $play->answer($game, $participant, $data['choice'], (int) ($data['question_number'] ?? 1), $receivedAt);

        if ($request->expectsJson()) {
            return response()->json(['answer' => $answer->selected_option], headers: ['Cache-Control' => 'no-store']);
        }

        return to_route('live-games.player.show', $game->join_code);
    }

    private function participant(Request $request, LiveGame $game): ?LiveGameParticipant
    {
        $session = $request->session()->get('live_player');

        if (($session['game_id'] ?? null) !== $game->id) {
            return null;
        }

        return $game->participants()
            ->where('session_token', hash('sha256', $session['token']))
            ->find($session['id']);
    }
}
