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
    <body class="hub-theme min-h-screen bg-stone-100 text-stone-700 antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center px-4 py-10">
            <a href="{{ url('/') }}" class="mb-6 flex justify-center">
                @include('layouts.partials.brand', ['logoClass' => 'h-10', 'nameClass' => 'text-2xl'])
            </a>

            <div class="border border-stone-200 bg-white">
                <div class="bg-stone-950 px-6 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-brand">Area riservata</p>
                    <h1 class="text-base leading-tight font-bold text-white">@yield('heading', 'Back office')</h1>
                </div>
                <div class="px-6 py-6">
                    @yield('content')
                </div>
            </div>
        </main>
    </body>
</html>
