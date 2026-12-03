@php
    $title = $question->exists ? 'Edit pertanyaan' : 'Tambah pertanyaan';
    $prompt = old('prompt', $question->prompt);
@endphp

<x-layout :title="$title">
    <div class="max-w-3xl">
        <a href="{{ route('quizzes.show', $quiz) }}" class="text-sm font-semibold text-red-700">← {{ $quiz->title }}</a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight">{{ $title }}</h1>

        <form method="POST" enctype="multipart/form-data" action="{{ $question->exists ? route('quizzes.questions.update', [$quiz, $question]) : route('quizzes.questions.store', $quiz) }}" class="mt-6 space-y-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($question->exists)
                @method('PATCH')
            @endif

            <div>
                <label for="prompt" class="mb-1.5 block text-sm font-semibold">Pertanyaan</label>
                <textarea id="prompt" name="prompt" rows="3" maxlength="2000" required
                    @error('prompt') aria-invalid="true" aria-describedby="prompt-error" @enderror
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 focus:border-red-600 focus:outline-2 focus:outline-offset-1 focus:outline-red-600">{{ is_scalar($prompt) ? $prompt : '' }}</textarea>
                @error('prompt')
                    <p id="prompt-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <fieldset>
                <legend class="mb-3 text-sm font-semibold">Pilihan jawaban</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (\App\Models\QuizQuestion::OPTIONS as $option)
                        <x-field :name="'option_'.strtolower($option)" :label="'Pilihan '.$option" :value="$question->options[$option] ?? ''" maxlength="255" required />
                    @endforeach
                </div>
            </fieldset>

            <div class="grid items-start gap-4 sm:grid-cols-2">
                <div>
                    <label for="correct_option" class="mb-1.5 block text-sm font-semibold">Jawaban benar</label>
                    <select id="correct_option" name="correct_option" required
                        @error('correct_option') aria-invalid="true" aria-describedby="correct-option-error" @enderror
                        class="block min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 focus:border-red-600 focus:outline-2 focus:outline-offset-1 focus:outline-red-600">
                        <option value="">Pilih satu jawaban</option>
                        @foreach (\App\Models\QuizQuestion::OPTIONS as $option)
                            <option value="{{ $option }}" @selected(old('correct_option', $question->correct_option) === $option)>Pilihan {{ $option }}</option>
                        @endforeach
                    </select>
                    @error('correct_option')
                        <p id="correct-option-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-field name="duration_seconds" label="Batas waktu (detik)" type="number" min="1" max="300" :value="$question->duration_seconds ?? \App\Models\QuizQuestion::DEFAULT_DURATION_SECONDS" required />
            </div>

            <section class="space-y-4 border-t border-slate-200 pt-5" aria-labelledby="image-heading">
                <h2 id="image-heading" class="font-semibold">Gambar pertanyaan</h2>
                @if ($question->image_path)
                    <img src="{{ route('quizzes.questions.image', [$quiz, $question]) }}" alt="{{ $question->image_alt }}" class="max-h-52 max-w-full rounded-lg border border-slate-200 object-contain">
                    <label class="flex items-center gap-2 text-sm">
                        <input name="remove_image" type="checkbox" value="1" @checked(old('remove_image')) class="size-4 accent-red-700">
                        Hapus gambar saat ini
                    </label>
                    @error('remove_image')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                @endif

                <div>
                    <label for="image" class="mb-1.5 block text-sm font-semibold">{{ $question->image_path ? 'Ganti gambar (opsional)' : 'Unggah gambar (opsional)' }}</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                        aria-describedby="image-hint @error('image') image-error @enderror"
                        @error('image') aria-invalid="true" @enderror
                        class="block w-full rounded-lg border border-slate-300 p-2 text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold">
                    <p id="image-hint" class="mt-2 text-sm text-slate-600">JPG, PNG, atau WebP hingga 2 MB dan 4096 × 4096 piksel.</p>
                    @error('image')
                        <p id="image-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-field name="image_alt" label="Deskripsi gambar (wajib jika memakai gambar)" :value="$question->image_alt" maxlength="255" />
            </section>

            <x-button>Simpan pertanyaan</x-button>
        </form>

        @if ($question->exists)
            <details class="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                <summary class="cursor-pointer text-sm font-semibold text-red-700">Hapus pertanyaan</summary>
                <p class="mt-3 text-sm text-slate-700">Pertanyaan ini akan dihapus dari template kuis.</p>
                <form method="POST" action="{{ route('quizzes.questions.destroy', [$quiz, $question]) }}" class="mt-2">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger">Ya, hapus pertanyaan</x-button>
                </form>
            </details>
        @endif
    </div>
</x-layout>
