<x-layout :title="$courseClass->exists ? 'Edit kelas' : 'Tambah kelas'">
    <div class="max-w-xl">
        <a href="{{ $courseClass->exists ? route('classes.show', $courseClass) : route('classes.index') }}" class="text-sm font-semibold text-red-700">← Kembali ke kelas</a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight">{{ $courseClass->exists ? 'Edit kelas' : 'Tambah kelas' }}</h1>
        <form method="POST" action="{{ $courseClass->exists ? route('classes.update', $courseClass) : route('classes.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            @if ($courseClass->exists)
                @method('PATCH')
            @endif
            <x-field name="class_code" label="Kelas ID" :value="$courseClass->class_code" maxlength="100" placeholder="2026/1/BIFW-217-L" required />
            <x-field name="course_name" label="Nama mata kuliah" :value="$courseClass->course_name" maxlength="255" required />
            <x-field name="section" label="Kelas" :value="$courseClass->section" maxlength="30" required />
            <x-field name="lecturer_name" label="Dosen pengampu (opsional)" :value="$courseClass->lecturer_name" maxlength="255" />
            <x-button>Simpan kelas</x-button>
        </form>
    </div>
</x-layout>
