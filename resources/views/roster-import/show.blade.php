<x-layout title="Pratinjau impor">
    <a href="{{ route('roster-import.create') }}" class="text-sm font-semibold text-red-700">← Unggah workbook lain</a>

    <header class="mb-7 mt-4">
        <h1 class="text-4xl font-semibold tracking-tight">Pratinjau impor</h1>
        <p class="mt-2 text-slate-600">Lembar {{ $workbook['sheet'] }}. Data disimpan setelah Anda mengonfirmasi impor.</p>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="class-heading">
        <h2 id="class-heading" class="text-lg font-semibold">{{ $preview['class_id'] ? 'Kelas yang sudah ada' : 'Kelas baru' }}</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach (['class_code' => 'Kelas ID', 'course_name' => 'Nama MK', 'section' => 'Kelas', 'lecturer_name' => 'Dosen Pengampu'] as $field => $label)
                <div class="min-w-0">
                    <dt class="text-sm font-semibold text-slate-600">{{ $label }}</dt>
                    <dd class="break-words">{{ $workbook['class'][$field] ?? '—' }}</dd>
                    @if ($preview['saved_class'] !== null && $preview['saved_class'][$field] !== $workbook['class'][$field])
                        <dd class="break-words text-sm text-amber-800">Sebelumnya {{ $preview['saved_class'][$field] ?? '—' }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    </section>

    <dl class="my-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach (['new' => 'Mahasiswa baru', 'existing' => 'NIM cocok', 'add' => 'Pendaftaran baru', 'reactivate' => 'Pendaftaran diaktifkan', 'enrolled' => 'Sudah terdaftar'] as $key => $label)
            <div class="flex flex-col rounded-xl border border-slate-200 bg-white px-4 py-3">
                <dt class="order-last text-sm text-slate-600">{{ $label }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">{{ $preview['counts'][$key] }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($preview['issues'] !== [])
        <section @class(['mb-6 rounded-xl border p-4', 'border-red-200 bg-red-50 text-red-950' => $preview['blocked'], 'border-amber-200 bg-amber-50 text-amber-950' => ! $preview['blocked']]) aria-labelledby="issues-heading">
            <h2 id="issues-heading" class="font-semibold">{{ $preview['blocked'] ? 'Perbaiki workbook sebelum mengimpor' : 'Catatan workbook' }}</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach ($preview['issues'] as $issue)
                    <li>Baris {{ $issue['row'] }}. {{ $issue['message'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($preview['rows'] !== [])
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white" aria-labelledby="roster-heading">
            <h2 id="roster-heading" class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Daftar mahasiswa</h2>
            <ul class="divide-y divide-slate-200">
                @foreach ($preview['rows'] as $row)
                    <li class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2 px-5 py-3">
                        <div class="min-w-0">
                            <p class="break-words font-semibold">{{ $row['name'] }}</p>
                            <p class="break-words text-sm text-slate-600">{{ $row['nim'] }} · Baris {{ $row['row'] }}</p>
                            @if ($row['conflict'])
                                <p class="mt-1 break-words text-sm font-medium text-amber-800">Nama tersimpan: {{ $row['saved_name'] }}</p>
                            @endif
                        </div>
                        <p class="text-sm text-slate-600">{{ match ($row['membership']) {
                            'add' => 'Pendaftaran baru',
                            'reactivate' => 'Pendaftaran diaktifkan kembali',
                            'enrolled' => 'Sudah terdaftar',
                        } }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @error('import')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    @unless ($preview['blocked'])
        <form method="POST" action="{{ route('roster-import.confirm', $token) }}" class="mt-6 space-y-4">
            @csrf

            @if ($preview['counts']['conflict'] > 0)
                <div class="max-w-lg rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <label class="flex gap-3 font-semibold text-amber-950">
                        <input type="checkbox" name="update_names" value="1" class="mt-1 size-4 shrink-0 accent-red-700">
                        Ganti {{ $preview['counts']['conflict'] }} nama yang berbeda dengan nama dari workbook
                    </label>
                    <p class="ml-7 mt-1 text-sm text-amber-900">Jika dipilih, perubahan nama berlaku di semua kelas. Jika dibiarkan kosong, nama tersimpan tetap digunakan.</p>
                </div>
            @endif

            <x-button>Konfirmasi impor</x-button>
        </form>
    @endunless

    <form method="POST" action="{{ route('roster-import.destroy', $token) }}" class="mt-3">
        @csrf
        @method('DELETE')
        <x-button variant="secondary">{{ $preview['blocked'] ? 'Unggah workbook yang sudah diperbaiki' : 'Batal' }}</x-button>
    </form>
</x-layout>
