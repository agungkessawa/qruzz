<x-layout title="Masuk">
    <section class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:mt-9 sm:p-8">
        <h1 class="text-3xl font-semibold tracking-tight">Masuk sebagai admin</h1>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf

            <x-field name="email" label="Email" type="email" autocomplete="username" maxlength="255" required />
            <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password" required />

            <x-button class="w-full">Masuk</x-button>
        </form>
    </section>
</x-layout>
