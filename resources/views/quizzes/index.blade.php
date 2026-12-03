<x-layout title="Kuis">
    <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-4xl font-semibold tracking-tight">Kuis</h1>
            <p class="mt-2 text-sm text-slate-600">Simpan satu set pertanyaan untuk digunakan kembali di berbagai kelas.</p>
        </div>
        <x-button :href="route('quizzes.create')">Buat template</x-button>
    </div>

    <x-archive-tabs route-name="quizzes.index" :archived="$archived" />

    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
        @forelse ($quizzes as $quiz)
            <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                <div class="min-w-0">
                    <p class="break-words font-semibold">{{ $quiz->title }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $quiz->questions_count }} pertanyaan</p>
                </div>

                @if ($archived)
                    <form method="POST" action="{{ route('quizzes.restore', $quiz) }}">
                        @csrf
                        @method('PATCH')
                        <x-button variant="secondary">Pulihkan</x-button>
                    </form>
                @else
                    <x-button :href="route('quizzes.show', $quiz)" variant="secondary">Buka kuis</x-button>
                @endif
            </li>
        @empty
            <li class="px-5 py-10 text-center text-sm text-slate-600">Belum ada template kuis {{ $archived ? 'di arsip' : 'aktif' }}.</li>
        @endforelse
    </ul>

    @if ($quizzes->hasPages())
        <div class="mt-5">{{ $quizzes->links() }}</div>
    @endif
</x-layout>
