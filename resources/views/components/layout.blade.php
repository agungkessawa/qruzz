@props(['title', 'presentation' => false])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · QRuzz</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    @unless ($presentation)
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4 sm:px-8">
            <a href="{{ route('home') }}" class="shrink-0">
                <img src="{{ asset('qruzz-logo.png') }}" alt="QRuzz" width="116" height="39" class="h-auto w-29">
            </a>

            @auth
                <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium">
                    @can('manage-rosters')
                        <a href="{{ route('classes.index') }}" @class(['text-red-700' => request()->routeIs('classes.*'), 'text-slate-600' => ! request()->routeIs('classes.*')])>Kelas</a>
                        <a href="{{ route('students.index') }}" @class(['text-red-700' => request()->routeIs('students.*'), 'text-slate-600' => ! request()->routeIs('students.*')])>Mahasiswa</a>
                    @endcan
                    @can('manage-quizzes')
                        <a href="{{ route('quizzes.index') }}" @class(['text-red-700' => request()->routeIs('quizzes.*'), 'text-slate-600' => ! request()->routeIs('quizzes.*')])>Kuis</a>
                    @endcan
                    @can('manage-live-games')
                        <a href="{{ route('live-games.host.create') }}" @class(['text-red-700' => request()->routeIs('live-games.host.*'), 'text-slate-600' => ! request()->routeIs('live-games.host.*')])>Ruang</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50" type="submit">Keluar</button>
                    </form>
                </nav>
            @endauth
        </div>
    </header>
    @endunless

    <main @class(['mx-auto px-5 py-8 sm:px-8 sm:py-12', 'max-w-7xl' => $presentation, 'max-w-6xl' => ! $presentation])>
        @if (session('status'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
