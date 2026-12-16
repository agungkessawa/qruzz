<x-layout title="Buka ruang kuis">
    <div class="max-w-xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-4xl font-semibold tracking-tight">Buka ruang kuis</h1>
            <x-button :href="route('live-games.host.history')" variant="secondary">Riwayat</x-button>
        </div>
        <p class="mt-3 text-slate-600">Pilih kelas dan template untuk memulai kuis.</p>

        @if ($activeGame)
            <section class="mt-6 space-y-3 rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold">Ada ruang yang sedang aktif</h2>
                @can('host-live-game', $activeGame)
                    <p class="text-sm text-slate-600">{{ $activeGame->quiz_title }} · {{ $activeGame->class_label }}</p>
                    <x-button :href="route('live-games.host.show', $activeGame)">Kembali ke ruang</x-button>
                @endcan
            </section>
        @elseif ($classes->isEmpty() || $quizzes->isEmpty())
            <section class="mt-6 space-y-3 rounded-2xl border border-slate-200 bg-white p-5">
                <p>Untuk membuka ruang, siapkan kelas dengan mahasiswa aktif dan template dengan minimal satu pertanyaan.</p>
                <div class="flex flex-wrap gap-3">
                    <x-button :href="route('classes.index')" variant="secondary">Lihat kelas</x-button>
                    <x-button :href="route('quizzes.index')" variant="secondary">Lihat kuis</x-button>
                </div>
            </section>
        @else
            <form method="POST" action="{{ route('live-games.host.store') }}" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                @csrf
                <div>
                    <label for="course_class_id" class="mb-2 block text-sm font-semibold">Kelas</label>
                    <select id="course_class_id" name="course_class_id" required class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3">
                        <option value="">Pilih kelas</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('course_class_id') === (string) $class->id)>{{ $class->class_code }} · {{ $class->course_name }}</option>
                        @endforeach
                    </select>
                    @error('course_class_id')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="quiz_template_id" class="mb-2 block text-sm font-semibold">Template kuis</label>
                    <select id="quiz_template_id" name="quiz_template_id" required class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3">
                        <option value="">Pilih template</option>
                        @foreach ($quizzes as $quiz)
                            <option value="{{ $quiz->id }}" @selected((string) old('quiz_template_id', $selectedQuiz) === (string) $quiz->id)>{{ $quiz->title }}</option>
                        @endforeach
                    </select>
                    @error('quiz_template_id')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="duration_seconds" class="mb-2 block text-sm font-semibold">Waktu per soal (detik)</label>
                    <input id="duration_seconds" type="number" name="duration_seconds" min="1" max="300" value="{{ old('duration_seconds') }}"
                        placeholder="Ikuti waktu dari template" class="min-h-11 w-full rounded-lg border border-slate-300 px-3">
                    <p class="mt-2 text-sm text-slate-600">Isi 1–300 detik untuk semua soal di ruang ini, atau kosongkan agar setiap soal mengikuti template.</p>
                    @error('duration_seconds')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-start gap-3 text-sm font-semibold">
                    <input type="checkbox" name="show_questions" value="1" @checked(old('show_questions')) class="size-5 shrink-0 accent-red-700">
                    Tampilkan soal dan pilihan jawaban di perangkat peserta
                </label>
                @error('show_questions')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                @error('room')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                <x-button>Buka lobi</x-button>
            </form>
        @endif
    </div>
</x-layout>
