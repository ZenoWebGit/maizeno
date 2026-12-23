<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php
            $pageTitle = trim($__env->yieldContent('title', 'Schede prodotto'));
            $titleSuffix = $hubShop?->name ?? config('app.name');
        @endphp
        <title>{!! $pageTitle !!}@if (! str_contains(html_entity_decode($pageTitle, ENT_QUOTES), $titleSuffix)) · {{ $titleSuffix }}@endif</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="hub-theme min-h-screen bg-white text-stone-700 antialiased">
        @php
            $navLink = 'border-b-2 py-4 text-[13px] font-bold uppercase tracking-[0.2em] whitespace-nowrap';
            $navState = fn (bool $active) => $active ? 'border-stone-950 text-stone-950' : 'border-transparent text-stone-700 hover:text-stone-950';
        @endphp

        <div class="bg-stone-950 text-white">
            <div class="mx-auto flex max-w-[100rem] items-center justify-between gap-4 px-5 py-2 text-[11px] font-bold uppercase tracking-[0.2em]">
                <span class="text-brand">Revisione schede prodotto</span>
                <div class="flex items-center gap-5">
                    <span class="hidden font-normal normal-case tracking-normal text-stone-300 sm:inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="font-bold uppercase tracking-[0.2em] hover:text-brand">Esci</button>
                    </form>
                </div>
            </div>
        </div>

        <header class="mx-auto flex max-w-[100rem] items-center justify-center px-5 py-5">
            <a href="{{ route('admin.hub.products.index') }}" class="block">
                @if ($hubShop?->logo_url)
                    <img src="{{ $hubShop->logo_url }}" alt="{{ $hubShop->name }}" referrerpolicy="no-referrer" class="h-11 w-auto">
                @else
                    <span class="text-2xl font-black uppercase tracking-[0.12em] text-stone-950">{{ $hubShop?->name ?? config('app.name') }}</span>
                @endif
            </a>
        </header>

        <nav class="bg-stone-100" aria-label="Sezioni">
            <div class="mx-auto flex max-w-[100rem] items-center gap-8 overflow-x-auto px-5">
                <a href="{{ route('admin.hub.products.index', array_filter(['shop' => $hubShop?->id])) }}" class="{{ $navLink }} {{ $navState(request()->routeIs('admin.hub.products.*')) }}">Schede prodotto</a>
                @if ($hubShop)
                    <a href="{{ route('admin.hub.shops.categories.index', $hubShop) }}" class="{{ $navLink }} {{ $navState(request()->routeIs('admin.hub.shops.categories.*')) }}">Categorie</a>
                    <a href="{{ route('admin.hub.shops.brands.index', $hubShop) }}" class="{{ $navLink }} {{ $navState(request()->routeIs('admin.hub.shops.brands.*')) }}">Marche</a>
                @endif
                <a href="{{ route('admin.hub.shops.index') }}" class="{{ $navLink }} {{ $navState(request()->routeIs('admin.hub.shops.index', 'admin.hub.shops.create', 'admin.hub.shops.edit')) }}">Negozi</a>
                <a href="{{ route('admin.dashboard') }}" class="{{ $navLink }} {{ $navState(false) }} ml-auto">Pannello</a>
            </div>
        </nav>

        <main class="mx-auto max-w-[100rem] px-5 py-8">
            <h1 class="mb-6 text-xl font-bold uppercase tracking-[0.2em] text-stone-950">@yield('heading')</h1>

            @if ($errors->has('review') || $errors->has('shop'))
                <div class="mb-5 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $errors->first('review') ?: $errors->first('shop') }}
                </div>
            @endif

            @if (session('status'))
                <div class="mb-5 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </main>
    </body>
</html>
