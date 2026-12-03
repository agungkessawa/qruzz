<x-layout :title="$quiz->title">
    <a href="{{ route('quizzes.index') }}" class="text-sm font-semibold text-red-700">← Semua kuis</a>

    <header class="mb-8 mt-4 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="break-words text-3xl font-semibold tracking-tight sm:text-4xl">{{ $quiz->title }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $questions->count() }} pertanyaan</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($questions->isNotEmpty())
                <x-button :href="route('live-games.host.create', ['quiz' => $quiz->id])">Buka ruang</x-button>
            @endif
            <x-button :href="route('quizzes.edit', $quiz)" variant="secondary">Ubah judul</x-button>
            <x-button :href="route('quizzes.questions.create', $quiz)" variant="secondary">Tambah pertanyaan</x-button>
        </div>
    </header>

    <ol class="space-y-4" aria-label="Urutan pertanyaan">
        @forelse ($questions as $question)
            <li class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-slate-600">Pertanyaan {{ $loop->iteration }} · {{ $question->duration_seconds }} detik</h2>
                    <x-button :href="route('quizzes.questions.edit', [$quiz, $question])" variant="secondary">Edit</x-button>
                </div>

                <x-quiz-markdown :content="$question->prompt" class="mt-3 text-lg leading-relaxed" />

                @if ($question->image_path)
                    <img src="{{ route('quizzes.questions.image', [$quiz, $question]) }}" alt="{{ $question->image_alt }}" loading="lazy" class="mt-4 max-h-48 max-w-full rounded-lg border border-slate-200 object-contain">
                @endif

                <ul class="mt-4 grid gap-2 sm:grid-cols-2" aria-label="Pilihan jawaban">
                    @foreach ($question->options as $option => $answer)
                        <li @class([
                            'flex min-w-0 items-start gap-2 rounded-lg border px-3 py-2 text-sm',
                            'border-emerald-200 bg-emerald-50 text-emerald-950' => $question->correct_option === $option,
                            'border-slate-200 bg-slate-50 text-slate-800' => $question->correct_option !== $option,
                        ])>
                            <span class="shrink-0 font-semibold">{{ $option }}.</span>
                            <div class="min-w-0 flex-1">
                                <x-quiz-markdown :content="$answer" />
                                @if ($question->correct_option === $option)
                                    <span class="mt-1 inline-block text-xs font-semibold">Benar</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                @unless ($loop->first && $loop->last)
                    <form method="POST" action="{{ route('quizzes.questions.move', [$quiz, $question]) }}" class="mt-4 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        @unless ($loop->first)
                            <x-button variant="secondary" name="direction" value="up" aria-label="Naikkan pertanyaan {{ $loop->iteration }}">↑ Naikkan</x-button>
                        @endunless
                        @unless ($loop->last)
                            <x-button variant="secondary" name="direction" value="down" aria-label="Turunkan pertanyaan {{ $loop->iteration }}">↓ Turunkan</x-button>
                        @endunless
                    </form>
                @endunless
            </li>
        @empty
            <li class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-600">Belum ada pertanyaan. Tambahkan pertanyaan pertama untuk mengisi kuis ini.</li>
        @endforelse
    </ol>

    <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" class="mt-6">
        @csrf
        @method('DELETE')
        <x-button variant="danger">Arsipkan template</x-button>
    </form>
</x-layout>
