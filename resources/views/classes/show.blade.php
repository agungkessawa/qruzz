<x-layout :title="$courseClass->course_name">
    <a href="{{ route('classes.index') }}" class="text-sm font-semibold text-red-700">← Semua kelas</a>

    <header class="mb-8 mt-4 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-600">{{ $courseClass->class_code }} · Kelas {{ $courseClass->section }}</p>
            <h1 class="mt-1 break-words text-3xl font-semibold tracking-tight sm:text-4xl">{{ $courseClass->course_name }}</h1>
            @if ($courseClass->lecturer_name)
                <p class="mt-2 text-slate-600">{{ $courseClass->lecturer_name }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('classes.results.show', $courseClass)">Hasil kelas</x-button>
            <x-button :href="route('classes.edit', $courseClass)" variant="secondary">Edit kelas</x-button>
            <form method="POST" action="{{ route('classes.destroy', $courseClass) }}">
                @csrf
                @method('DELETE')
                <x-button variant="danger">Arsipkan kelas</x-button>
            </form>
        </div>
    </header>

    <div class="grid items-start gap-6 md:grid-cols-[minmax(0,1fr)_18rem]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Daftar mahasiswa ({{ $students->total() }})</h2>
            <ul class="divide-y divide-slate-200">
                @forelse ($students as $student)
                    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $student->name }}</p>
                            <p class="text-sm tabular-nums text-slate-600">{{ $student->nim }}</p>
                        </div>
                        <form method="POST" action="{{ route('classes.enrollments.destroy', [$courseClass, $student]) }}">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger" aria-label="Keluarkan {{ $student->name }}">Keluarkan</x-button>
                        </form>
                    </li>
                @empty
                    <li class="px-5 py-8 text-sm text-slate-600">Belum ada mahasiswa di kelas ini.</li>
                @endforelse
            </ul>
            @if ($students->hasPages())
                <div class="border-t border-slate-200 p-4">{{ $students->links() }}</div>
            @endif
        </section>

        <section class="order-first rounded-2xl border border-slate-200 bg-white p-5 md:order-none">
            <h2 class="text-lg font-semibold">Daftarkan mahasiswa</h2>
            <form method="POST" action="{{ route('classes.enrollments.store', $courseClass) }}" class="mt-4 space-y-4">
                @csrf
                <x-field name="nim" label="NIM" inputmode="numeric" maxlength="32" required />
                <x-button class="w-full">Daftarkan</x-button>
            </form>
            <a href="{{ route('students.create') }}" class="mt-4 inline-block text-sm font-semibold text-red-700">Buat data mahasiswa baru</a>
        </section>
    </div>
</x-layout>
