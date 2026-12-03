<x-layout title="Kuis kelas">
    <section class="grid min-h-[65vh] items-center gap-12 sm:grid-cols-2">
        <div>
            <h1 class="max-w-xl text-5xl font-semibold tracking-tight text-slate-950 sm:text-6xl">Kuis langsung di kelas</h1>
            <p class="mt-5 max-w-md text-lg leading-relaxed text-slate-600">Kelola kelas dan daftar mahasiswa untuk sesi kuis QRuzz.</p>
            <div class="mt-7">
                @can('manage-rosters')
                    <x-button :href="route('classes.index')">Buka daftar kelas</x-button>
                @endcan
                @guest
                    <x-button :href="route('login')">Masuk sebagai admin</x-button>
                @endguest
            </div>
        </div>
        <div class="flex aspect-4/3 items-center justify-center rounded-3xl border border-red-100 bg-red-50 p-8 sm:p-12" aria-hidden="true">
            <img src="{{ asset('qruzz-logo.png') }}" alt="" width="420" height="140" class="h-auto w-full max-w-sm">
        </div>
    </section>
</x-layout>
