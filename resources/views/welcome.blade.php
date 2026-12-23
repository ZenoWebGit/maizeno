<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-stone-950 text-stone-100 antialiased">
        <div class="relative isolate flex min-h-screen flex-col overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(234,179,8,0.18),_transparent_42%),radial-gradient(circle_at_bottom_right,_rgba(120,53,15,0.35),_transparent_40%)]"></div>
            <header class="relative mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400 font-semibold text-stone-950">M</span>
                    <span class="font-semibold">{{ config('app.name') }}</span>
                </div>
                <a href="{{ route('admin.login') }}" class="rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-stone-950 hover:bg-amber-300">
                    Back office
                </a>
            </header>
            <main class="relative mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-6 py-16">
                <p class="text-sm uppercase tracking-[0.25em] text-amber-300">Piattaforma</p>
                <h1 class="mt-4 max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">Gestisci Maizeno da un unico pannello.</h1>
                <p class="mt-5 max-w-xl text-base text-stone-300">Accedi al back office per consultare la dashboard e amministrare gli utenti.</p>
                <div class="mt-8">
                    <a href="{{ route('admin.login') }}" class="inline-flex rounded-xl bg-white px-5 py-3 text-sm font-semibold text-stone-950 hover:bg-stone-100">
                        Vai al login
                    </a>
                </div>
            </main>
        </div>
    </body>
</html>
