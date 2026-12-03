<x-layout title="Mahasiswa">
    <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-4xl font-semibold tracking-tight">Mahasiswa</h1>
        <x-button :href="route('students.create')">Tambah mahasiswa</x-button>
    </div>

    <x-archive-tabs route-name="students.index" :archived="$archived" />

    <ul class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
        @forelse ($students as $student)
            <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                <div class="min-w-0">
                    <p class="break-words font-semibold">{{ $student->name }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $student->nim }} · {{ $student->course_classes_count }} kelas</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($archived)
                        <form method="POST" action="{{ route('students.restore', $student) }}">
                            @csrf
                            @method('PATCH')
                            <x-button variant="secondary">Pulihkan</x-button>
                        </form>
                    @else
                        <x-button :href="route('students.edit', $student)" variant="secondary">Edit</x-button>
                        <form method="POST" action="{{ route('students.destroy', $student) }}">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger" aria-label="Arsipkan {{ $student->name }}">Arsipkan</x-button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="px-5 py-10 text-center text-sm text-slate-600">Belum ada mahasiswa {{ $archived ? 'di arsip' : 'aktif' }}.</li>
        @endforelse
    </ul>

    @if ($students->hasPages())
        <div class="mt-5">{{ $students->links() }}</div>
    @endif
</x-layout>
