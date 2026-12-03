<x-layout :title="$quiz->exists ? 'Ubah judul kuis' : 'Buat template kuis'">
    <div class="max-w-xl">
        <a href="{{ $quiz->exists ? route('quizzes.show', $quiz) : route('quizzes.index') }}" class="text-sm font-semibold text-red-700">← Kembali ke kuis</a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight">{{ $quiz->exists ? 'Ubah judul kuis' : 'Buat template kuis' }}</h1>
        <form method="POST" action="{{ $quiz->exists ? route('quizzes.update', $quiz) : route('quizzes.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($quiz->exists)
                @method('PATCH')
            @endif

            <x-field name="title" label="Judul kuis" :value="$quiz->title" maxlength="150" required />

            <x-button>{{ $quiz->exists ? 'Simpan judul' : 'Buat template' }}</x-button>
        </form>
    </div>
</x-layout>
