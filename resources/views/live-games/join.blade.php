<x-layout :title="'Gabung · '.$game->quiz_title">
    <section class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-semibold text-slate-600">{{ $game->class_label }}</p>
        <h1 class="mt-2 break-words text-3xl font-semibold tracking-tight">{{ $game->quiz_title }}</h1>

        @if ($joinable)
            <form method="POST" action="{{ route('live-games.join.store', $game->join_code) }}" class="mt-6 space-y-4">
                @csrf
                <x-field name="nim" label="NIM" inputmode="numeric" autocomplete="off" maxlength="32" pattern="[0-9]+" required />
                <x-button class="w-full">Gabung permainan</x-button>
            </form>
        @else
            <p class="mt-5 text-slate-700">{{ $game->state === 'finished' ? 'Ruang ini sudah selesai.' : 'Pendaftaran ditutup. Hubungi host jika perlu pindah perangkat.' }}</p>
        @endif
    </section>
</x-layout>
