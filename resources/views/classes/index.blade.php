<x-layout title="Kelas">
    <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-4xl font-semibold tracking-tight">Kelas</h1>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('roster-import.create')" variant="secondary">Impor Excel</x-button>
            <x-button :href="route('classes.create')">Tambah kelas</x-button>
        </div>
    </div>

    <x-archive-tabs route-name="classes.index" :archived="$archived" />

    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
        @forelse ($courseClasses as $courseClass)
            <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-600">{{ $courseClass->class_code }}</p>
                    <p class="mt-1 break-words font-semibold">{{ $courseClass->course_name }} · {{ $courseClass->section }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $courseClass->students_count }} mahasiswa</p>
                </div>

                @if ($archived)
                    <form method="POST" action="{{ route('classes.restore', $courseClass) }}">
                        @csrf
                        @method('PATCH')
                        <x-button variant="secondary">Pulihkan</x-button>
                    </form>
                @else
                    <x-button :href="route('classes.show', $courseClass)" variant="secondary">Lihat kelas</x-button>
                @endif
            </li>
        @empty
            <li class="px-5 py-10 text-center text-sm text-slate-600">Belum ada kelas {{ $archived ? 'di arsip' : 'aktif' }}.</li>
        @endforelse
    </ul>

    @if ($courseClasses->hasPages())
        <div class="mt-5">{{ $courseClasses->links() }}</div>
    @endif
</x-layout>
