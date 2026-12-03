<x-layout :title="$student->exists ? 'Edit mahasiswa' : 'Tambah mahasiswa'">
    <div class="max-w-xl">
        <a href="{{ route('students.index') }}" class="text-sm font-semibold text-red-700">← Daftar mahasiswa</a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight">{{ $student->exists ? 'Edit mahasiswa' : 'Tambah mahasiswa' }}</h1>
        <form method="POST" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($student->exists)
                @method('PATCH')
            @endif
            <x-field name="nim" label="NIM" :value="$student->nim" inputmode="numeric" maxlength="32" required />
            <x-field name="name" label="Nama" :value="$student->name" maxlength="255" required />
            <x-button>Simpan mahasiswa</x-button>
        </form>
    </div>
</x-layout>
