@props(['routeName', 'archived'])

<nav aria-label="Status arsip" class="mb-5 flex items-center gap-1 rounded-xl bg-slate-100 p-1 text-sm font-semibold sm:w-fit">
    <a href="{{ route($routeName) }}" @if (! $archived) aria-current="page" @endif
        @class(['rounded-lg px-4 py-2', 'bg-white shadow-sm' => ! $archived, 'text-slate-600' => $archived])>Aktif</a>
    <a href="{{ route($routeName, ['archived' => 1]) }}" @if ($archived) aria-current="page" @endif
        @class(['rounded-lg px-4 py-2', 'bg-white shadow-sm' => $archived, 'text-slate-600' => ! $archived])>Arsip</a>
</nav>
