<x-quiz-markdown :content="$question['prompt']" class="text-2xl sm:text-3xl" />

@if ($question['image_path'])
    <img src="{{ route('live-games.projector.image', [$game->projector_code, 'question' => $game->question_number]) }}"
        alt="{{ $question['image_alt'] }}" class="max-h-96 max-w-full rounded-xl object-contain">
@endif

<ol class="grid gap-3 sm:grid-cols-2" aria-label="Pilihan jawaban">
    @foreach ($question['options'] as $letter => $choice)
        <li data-projector-choice="{{ $letter }}" class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-lg aria-current:border-emerald-500 aria-current:bg-emerald-50 sm:text-2xl">
            <span class="shrink-0 font-bold">{{ $letter }}.</span>
            <x-quiz-markdown :content="$choice" class="min-w-0 flex-1" />
        </li>
    @endforeach
</ol>
