<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@hasSection('title')@yield('title') · @endif{{ $hubShop?->name ?? config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="hub-theme min-h-screen bg-white text-stone-700 antialiased">
        <div class="bg-stone-950 text-white">
            <div class="mx-auto max-w-[100rem] px-5 py-2 text-[11px] font-bold uppercase tracking-[0.2em]">
                <span class="text-brand">Area riservata</span>
            </div>
        </div>

        <header class="mx-auto flex max-w-[100rem] items-center justify-center px-5 py-5">
            <a href="{{ url('/') }}" class="block">
                @include('layouts.partials.brand')
            </a>
        </header>

        <nav class="bg-stone-100" aria-label="Sezioni">
            <div class="mx-auto flex max-w-[100rem] items-center justify-center px-5">
                <a href="{{ route('admin.login') }}" class="border-b-2 py-4 text-[13px] font-bold uppercase tracking-[0.2em] whitespace-nowrap {{ request()->routeIs('admin.login') ? 'border-stone-950 text-stone-950' : 'border-transparent text-stone-700 hover:text-stone-950' }}">Back office</a>
            </div>
        </nav>

        <main class="mx-auto max-w-[100rem] px-5 py-12">
            @yield('content')
        </main>
    </body>
</html>
