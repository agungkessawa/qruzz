<x-layout :title="$game->quiz_title">
    <section class="mx-auto max-w-lg" data-live-game="player" data-state-url="{{ route('live-games.player.state', $game->join_code) }}"
        data-initial-state="{{ json_encode($state, JSON_THROW_ON_ERROR) }}">
        <p class="text-sm font-semibold text-slate-600">{{ $playerName }} · {{ $game->class_label }}</p>
        <h1 class="mt-2 break-words text-3xl font-semibold tracking-tight">{{ $game->quiz_title }}</h1>
        <p data-question-progress class="mt-1 text-sm text-slate-600"></p>

        <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <p data-game-status class="font-semibold" aria-live="polite"></p>
                <span data-game-timer hidden class="shrink-0 rounded-lg bg-slate-100 px-3 py-1 font-mono text-lg tabular-nums"></span>
            </div>
            <p data-connection-status role="status" class="mt-2 text-sm text-amber-800" hidden></p>
            <a data-rejoin-link href="{{ route('live-games.join', $game->join_code) }}" class="mt-2 inline-block text-sm font-semibold text-red-700 underline" hidden>Masuk kembali</a>

            @if ($game->question['show_questions'] ?? false)
                <div data-question-panel hidden class="mt-5 space-y-4">
                    @if ($game->showsPlayerQuestion($state['phase']))
                        @include('live-games.question', ['question' => $game->questionAt($game->question_number), 'forPlayer' => true])
                    @endif
                </div>
            @endif

            <form id="answer-form" method="POST" action="{{ route('live-games.player.answer', $game->join_code) }}" data-answer-form hidden class="mt-5">
                @csrf
                @unless ($game->question['show_questions'] ?? false)
                    <div class="grid grid-cols-2 gap-3">
                        @foreach (\App\Models\QuizQuestion::OPTIONS as $option)
                            <button type="submit" name="choice" value="{{ $option }}" data-answer-choice="{{ $option }}" aria-label="Pilih jawaban {{ $option }}"
                                class="min-h-18 rounded-xl border border-red-700 bg-white text-2xl font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:opacity-60">
                                {{ $option }}
                            </button>
                        @endforeach
                    </div>
                @endunless
            </form>

            <p data-answer-feedback class="mt-4 text-sm font-semibold" aria-live="polite" hidden></p>
            <div data-results-panel hidden class="mt-5 rounded-xl bg-emerald-50 p-4 text-emerald-950">
                <p>Jawaban benar <strong data-correct-option></strong></p>
                <p class="mt-1">Skor <strong data-personal-score class="tabular-nums"></strong></p>
            </div>
        </div>
    </section>
</x-layout>
