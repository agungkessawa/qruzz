<x-layout title="Impor daftar mahasiswa">
    <div class="max-w-xl">
        <a href="{{ route('classes.index') }}" class="text-sm font-semibold text-red-700">← Semua kelas</a>
        <h1 class="mt-4 text-4xl font-semibold tracking-tight">Impor daftar mahasiswa</h1>
        <p class="mt-3 leading-relaxed text-slate-600">Unggah Template Nilai untuk satu kelas. Tinjau kelas dan daftar mahasiswa sebelum menyimpan.</p>

        <form method="POST" action="{{ route('roster-import.store') }}" enctype="multipart/form-data" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            @csrf
            <div>
                <label for="workbook" class="mb-2 block text-sm font-semibold">Workbook Template Nilai</label>
                <input id="workbook" name="workbook" type="file" accept=".xlsx" required
                    aria-describedby="workbook-hint @error('workbook') workbook-error @enderror"
                    @error('workbook') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border border-slate-300 p-2 text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-900">
                <p id="workbook-hint" class="mt-2 text-sm text-slate-600">Format .xlsx, maksimal 2 MB dan 500 baris mahasiswa.</p>
                @error('workbook')
                    <p id="workbook-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <x-button>Tinjau impor</x-button>
        </form>
    </div>
</x-layout>
