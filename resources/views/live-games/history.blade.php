<x-layout title="Riwayat permainan">
    <a href="{{ route('live-games.host.create') }}" class="text-sm font-semibold text-red-700">← Kembali ke ruang</a>
    <h1 class="mb-6 mt-4 text-4xl font-semibold tracking-tight">Riwayat permainan</h1>

    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
        @forelse ($games as $game)
            <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                <div class="min-w-0">
                    <p class="break-words font-semibold">{{ $game->quiz_title }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $game->class_label }} · {{ $game->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
                </div>
                <x-button :href="route('live-games.host.results', $game)" variant="secondary">Lihat hasil</x-button>
            </li>
        @empty
            <li class="px-5 py-8 text-sm text-slate-600">Belum ada permainan yang selesai.</li>
        @endforelse
    </ul>
    @if ($games->hasPages())
        <div class="mt-5">{{ $games->links() }}</div>
    @endif
</x-layout>
