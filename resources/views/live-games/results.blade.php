<x-layout :title="'Hasil akhir · '.$game->quiz_title">
    <a href="{{ route('live-games.host.history') }}" class="text-sm font-semibold text-red-700">← Riwayat permainan</a>
    <header class="mt-4 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-4xl font-semibold tracking-tight">Hasil akhir</h1>
            <p class="mt-2 break-words text-lg font-semibold">{{ $game->quiz_title }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $game->class_label }} · {{ $questionCount }} pertanyaan · {{ $game->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('live-games.host.export', $game)">Unduh XLSX</x-button>
            <x-button :href="route('classes.results.show', ['courseClass' => $game->course_class_id])" variant="secondary">Hasil kelas</x-button>
        </div>
    </header>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-100">
                <tr>
                    <th scope="col" class="px-4 py-3">NIM</th>
                    <th scope="col" class="px-4 py-3">Nama</th>
                    <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Skor Murni</th>
                    <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Skor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($participants as $participant)
                    <tr>
                        <td class="px-4 py-3 tabular-nums">{{ $participant->nim }}</td>
                        <th scope="row" class="px-4 py-3 font-semibold">{{ $participant->student_name }}</th>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                            {{ round(100 * $participant->pure_score / $questionCount, 1) }}% ({{ $participant->pure_score }}/{{ $questionCount }})
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $participant->speed_score }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-slate-600">Belum ada peserta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layout>
