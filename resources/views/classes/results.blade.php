<x-layout :title="'Hasil kelas · '.$courseClass->course_name">
    <a href="{{ $courseClass->trashed() ? route('classes.index') : route('classes.show', $courseClass) }}" class="text-sm font-semibold text-red-700">← Kembali ke kelas</a>

    <header class="mt-4 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-4xl font-semibold tracking-tight">Hasil kelas</h1>
            <p class="mt-2 break-words text-lg font-semibold">{{ $courseClass->course_name }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $courseClass->class_code }} · Kelas {{ $courseClass->section }}</p>
        </div>
        @if ($games->isNotEmpty())
            <x-button :href="route('classes.results.export', ['courseClass' => $courseClass, ...array_filter($filters)])">Unduh XLSX</x-button>
        @endif
    </header>

    <form method="GET" action="{{ route('classes.results.show', $courseClass) }}" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
            <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                <label for="game_id" class="mb-1.5 block text-sm font-semibold">Permainan</label>
                <select id="game_id" name="game_id" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3"
                    @error('game_id') aria-invalid="true" aria-describedby="game-id-error" @enderror>
                    <option value="">Semua permainan</option>
                    @foreach ($availableGames as $game)
                        <option value="{{ $game->id }}" @selected((string) old('game_id', $filters['game_id'] ?? '') === (string) $game->id)>
                            {{ $game->quiz_title }} · {{ $game->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA · #{{ $game->id }}
                        </option>
                    @endforeach
                </select>
                @error('game_id')<p id="game-id-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <x-field name="from" label="Tanggal mulai (WITA)" type="date" :value="$filters['from'] ?? ''" />
            <x-field name="to" label="Tanggal akhir (WITA)" type="date" :value="$filters['to'] ?? ''" />
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            <x-button variant="secondary">Terapkan filter</x-button>
            @if (array_filter($filters))
                <x-button :href="route('classes.results.show', $courseClass)" variant="secondary">Hapus filter</x-button>
            @endif
        </div>
    </form>

    @error('export')
        <p role="alert" class="mt-4 text-sm text-red-700">{{ $message }}</p>
    @enderror

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <h2 class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Permainan terpilih ({{ $games->count() }})</h2>
        <ul class="divide-y divide-slate-200">
            @forelse ($games as $game)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <p class="break-words font-semibold">{{ $game->quiz_title }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $game->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA · #{{ $game->id }}</p>
                    </div>
                    <x-button :href="route('live-games.host.results', $game)" variant="secondary">Lihat hasil</x-button>
                </li>
            @empty
                <li class="px-5 py-8 text-sm text-slate-600">Belum ada permainan yang sesuai.</li>
            @endforelse
        </ul>
    </section>
</x-layout>
