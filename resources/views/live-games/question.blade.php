<x-quiz-markdown :content="$question['prompt']" :class="($forPlayer ?? false) ? 'text-lg' : 'text-2xl sm:text-3xl'" />

@if ($question['image_path'])
    <img src="{{ ($forPlayer ?? false) ? route('live-games.player.image', [$game->join_code, 'question' => $game->question_number]) : route('live-games.projector.image', [$game->projector_code, 'question' => $game->question_number]) }}"
        alt="{{ $question['image_alt'] }}" class="max-h-96 max-w-full rounded-xl object-contain">
@endif

<ol class="grid gap-3 {{ ($forPlayer ?? false) ? '' : 'sm:grid-cols-2' }}" aria-label="Pilihan jawaban">
    @foreach ($question['options'] as $letter => $choice)
        @if ($forPlayer ?? false)
            <li class="relative flex min-h-14 min-w-0 items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 py-3 has-enabled:hover:bg-red-50 has-aria-pressed:border-red-700 has-aria-pressed:bg-red-50">
                <span id="letter-{{ $letter }}" class="shrink-0 font-bold text-red-700">{{ $letter }}.</span>
                <x-quiz-markdown id="choice-{{ $letter }}" :content="$choice" class="min-w-0 flex-1" />
                <button type="submit" form="answer-form" name="choice" value="{{ $letter }}" data-answer-choice="{{ $letter }}"
                    aria-labelledby="letter-{{ $letter }} choice-{{ $letter }}" aria-pressed="false" disabled
                    class="absolute inset-0 rounded-xl enabled:cursor-pointer enabled:hover:ring-2 enabled:hover:ring-red-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 aria-pressed:ring-2 aria-pressed:ring-red-700"></button>
            </li>
        @else
            <li data-projector-choice="{{ $letter }}" class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 aria-current:border-emerald-500 aria-current:bg-emerald-50 text-lg sm:text-2xl">
                <span class="shrink-0 font-bold">{{ $letter }}.</span>
                <x-quiz-markdown :content="$choice" class="min-w-0 flex-1" />
            </li>
        @endif
    @endforeach
</ol>
