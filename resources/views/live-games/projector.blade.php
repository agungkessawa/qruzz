<x-layout :title="$game->quiz_title.' · Proyektor'" :presentation="true">
    <section data-live-game="projector" data-state-url="{{ route('live-games.projector.state', $game->projector_code) }}"
        data-initial-state="{{ json_encode($state, JSON_THROW_ON_ERROR) }}">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-lg font-semibold text-slate-600">{{ $game->class_label }}</p>
                <h1 class="mt-2 break-words text-4xl font-semibold tracking-tight lg:text-6xl">{{ $game->quiz_title }}</h1>
            </div>
            <img src="{{ asset('qruzz-logo.png') }}" alt="QRuzz" width="136" height="45" class="h-auto w-34">
        </header>

        <section data-lobby-panel hidden class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
            <div class="grid items-center gap-7 md:grid-cols-[minmax(0,1fr)_minmax(0,20rem)]">
                <div class="min-w-0">
                    <h2 class="text-3xl font-semibold tracking-tight sm:text-5xl">Pindai untuk bergabung</h2>
                    <p class="mt-4 text-xl text-slate-700">Buka tautan atau pindai kode QR, lalu masukkan NIM.</p>
                    <a href="{{ $joinUrl }}" class="mt-4 block break-all text-lg font-semibold text-red-700 underline sm:text-xl">{{ $joinUrl }}</a>
                    <p class="mt-6 text-2xl font-semibold"><span data-joined class="tabular-nums"></span> peserta bergabung</p>
                </div>
                <img src="{{ $joinQr }}" alt="Kode QR untuk bergabung" width="350" height="350" class="mx-auto h-auto w-full max-w-xs rounded-2xl bg-white">
            </div>
        </section>

        <div class="mb-4 mt-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p data-question-progress class="text-sm font-semibold text-slate-600"></p>
                <p data-game-status class="text-xl font-semibold text-slate-700" aria-live="polite"></p>
            </div>
            @can('host-live-game', $game)
                @foreach (['close' => 'Tutup jawaban', 'reveal' => 'Tampilkan hasil', 'next' => 'Pertanyaan berikutnya →'] as $action => $label)
                    <form method="POST" action="{{ route('live-games.host.update', $game) }}" data-host-action="{{ $action }}" hidden>
                        @csrf
                        <input type="hidden" name="action" value="{{ $action }}">
                        <input type="hidden" name="question_number" value="{{ $game->question_number }}">
                        <x-button>{{ $label }}</x-button>
                        <p data-action-error role="alert" hidden class="mt-2 text-red-700">Tindakan gagal. Coba lagi.</p>
                    </form>
                @endforeach
            @endcan
            <span data-game-timer hidden class="rounded-xl bg-slate-900 px-5 py-2 font-mono text-3xl text-white tabular-nums sm:text-5xl"></span>
        </div>
        <p role="status" data-connection-status class="mb-3 text-sm text-amber-800" hidden></p>

        <section data-question-panel hidden class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
            @include('live-games.question', ['game' => $game, 'question' => $question])
        </section>

        <section data-results-panel hidden class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
            <h2 class="text-3xl font-semibold tracking-tight">Peringkat Skor</h2>
            <p class="mt-2 text-xl text-emerald-900">Jawaban benar <strong data-correct-option></strong></p>
            <ol data-leaderboard class="mt-4 divide-y divide-slate-200 text-lg sm:text-2xl"></ol>
        </section>
    </section>
</x-layout>
