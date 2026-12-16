<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\LiveGame;
use App\Models\QuizTemplate;
use App\Services\LiveGamePlay;
use App\Services\LiveGameState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LiveGameHostController extends Controller
{
    public function create(Request $request): View
    {
        return view('live-games.create', [
            'activeGame' => LiveGame::query()->where('active_slot', 1)->first(),
            'classes' => CourseClass::query()->whereHas('students')->orderBy('class_code')->get(),
            'quizzes' => QuizTemplate::query()->whereHas('questions')->orderBy('title')->orderBy('id')->get(),
            'selectedQuiz' => $request->integer('quiz'),
        ]);
    }

    public function store(Request $request, LiveGamePlay $play): RedirectResponse
    {
        $data = $request->validate([
            'duration_seconds' => ['nullable', 'integer', 'between:1,300'],
            'show_questions' => ['sometimes', 'boolean'],
            'course_class_id' => ['required', 'integer', Rule::exists('course_classes', 'id')->withoutTrashed()],
            'quiz_template_id' => ['required', 'integer', Rule::exists('quiz_templates', 'id')->withoutTrashed()],
        ], [
            'duration_seconds.*' => 'Masukkan waktu antara 1 dan 300 detik dalam bilangan bulat.',
            'show_questions.*' => 'Pilihan tampilan soal tidak valid.',
            'course_class_id.*' => 'Pilih kelas yang aktif.',
            'quiz_template_id.*' => 'Pilih template kuis yang aktif.',
        ]);

        $game = $play->create($request->user(), (int) $data['course_class_id'], (int) $data['quiz_template_id'], $request->integer('duration_seconds') ?: null, $request->boolean('show_questions'));

        return to_route('live-games.host.show', $game);
    }

    public function show(Request $request, LiveGame $game, LiveGameState $state): Response
    {
        return response()->view('live-games.host', [
            'game' => $game,
            'state' => $state->host($game),
            'loopback' => in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true),
        ])->header('Cache-Control', 'no-store');
    }

    public function state(LiveGame $game, LiveGameState $state): JsonResponse
    {
        return response()->json($state->host($game), headers: ['Cache-Control' => 'no-store']);
    }

    public function update(Request $request, LiveGame $game, LiveGamePlay $play): RedirectResponse|Response
    {
        $data = $request->validate([
            'action' => ['required', 'string', Rule::in(['start', 'close', 'reveal', 'next', 'finish'])],
            'question_number' => [Rule::requiredIf($game->questionCount() > 1), 'integer', 'min:1'],
        ]);
        $play->transition($game, $data['action'], (int) ($data['question_number'] ?? 1));

        return $request->expectsJson() ? response()->noContent() : to_route('live-games.host.show', $game);
    }

    public function history(Request $request): View
    {
        $games = LiveGame::query()->completedBy($request->user())->orderByDesc('id')->simplePaginate(15);

        return view('live-games.history', compact('games'));
    }

    public function results(LiveGame $game): Response
    {
        abort_unless($game->hasFinalResults(), 404);
        $participants = $game->participants()->orderByDesc('speed_score')->orderBy('id')->get();

        return response()->view('live-games.results', [
            'game' => $game,
            'participants' => $participants,
            'questionCount' => $game->questionCount(),
        ])->header('Cache-Control', 'no-store');
    }

    public function participant(Request $request, LiveGame $game, int $participant, LiveGamePlay $play): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'string', Rule::in(['remove', 'release'])]]);
        $play->removeOrRelease($game, $participant, $data['action'] === 'remove');

        return to_route('live-games.host.show', $game);
    }
}
