<x-layout :title="$game->quiz_title.' · Host'">
    <section data-live-game="host" data-state-url="{{ route('live-games.host.state', $game) }}" data-initial-state="{{ json_encode($state, JSON_THROW_ON_ERROR) }}"
        data-participant-url="{{ route('live-games.host.participant', [$game, '__participant__']) }}">
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-slate-600">{{ $game->class_label }}</p>
                <h1 class="mt-2 break-words text-4xl font-semibold tracking-tight">{{ $game->quiz_title }}</h1>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($game->state === 'finished' && $game->revealed_at_ms !== null)
                    <x-button :href="route('live-games.host.results', $game)">Lihat hasil akhir</x-button>
                @endif
                <x-button :href="route('live-games.projector.show', $game->projector_code)" target="_blank" rel="noopener" variant="secondary">Buka proyektor ↗</x-button>
            </div>
        </header>

        @if ($loopback)
            <p class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">Untuk bergabung dari ponsel, buka halaman host memakai alamat jaringan laptop atau domain aplikasi sebelum membuka proyektor.</p>
        @endif

        <div class="grid items-start gap-5 md:grid-cols-[2fr_1fr]">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Kontrol permainan</h2>
                <p data-question-progress class="mt-1 text-sm text-slate-600"></p>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <p data-game-status class="font-semibold text-slate-700" aria-live="polite"></p>
                    <span data-game-timer hidden class="rounded-lg bg-slate-100 px-3 py-1 font-mono text-lg tabular-nums"></span>
                </div>
                <p data-connection-status role="status" class="mt-2 text-sm text-amber-800" hidden></p>
                @error('room')<p role="alert" class="mt-3 text-sm text-red-700">{{ $message }}</p>@enderror

                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach (['start' => 'Mulai pertanyaan', 'close' => 'Tutup jawaban', 'reveal' => 'Tampilkan hasil', 'next' => 'Pertanyaan berikutnya', 'finish' => 'Akhiri ruang'] as $action => $label)
                        <form method="POST" action="{{ route('live-games.host.update', $game) }}" data-host-action="{{ $action }}" hidden>
                            @csrf
                            <input type="hidden" name="action" value="{{ $action }}">
                            <input type="hidden" name="question_number" value="{{ $game->question_number }}">
                            <x-button :variant="$action === 'finish' ? 'secondary' : 'primary'">{{ $label }}</x-button>
                        </form>
                    @endforeach
                </div>
                <div class="mt-5 border-t border-slate-200 pt-4">
                    <h3 class="text-sm font-semibold">Tautan peserta</h3>
                    <a class="mt-1 block break-all text-sm text-red-700 underline" href="{{ route('live-games.join', $game->join_code) }}">{{ route('live-games.join', $game->join_code) }}</a>
                </div>
            </section>

            <dl class="grid grid-cols-2 gap-3 md:grid-cols-1">
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <dt class="text-sm text-slate-600">Bergabung</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums"><span data-joined></span> / {{ \App\Models\LiveGame::PLAYER_LIMIT }}</dd>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <dt class="text-sm text-slate-600">Menjawab pertanyaan ini</dt>
                    <dd data-answered class="mt-1 text-2xl font-semibold tabular-nums"></dd>
                </div>
            </dl>
        </div>

        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Peserta</h2>
            <p data-empty-players class="px-5 py-6 text-sm text-slate-600">Belum ada peserta yang bergabung.</p>
            <ul data-host-players class="divide-y divide-slate-200"></ul>
            <template data-host-player-template>
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p data-player-name class="break-words font-semibold"></p>
                        <p data-player-info class="text-sm text-slate-600"></p>
                    </div>
                    <form method="POST" data-participant-form>
                        @csrf
                        <input type="hidden" name="action">
                        <x-button variant="secondary" />
                    </form>
                </li>
            </template>
        </section>
    </section>
</x-layout>
