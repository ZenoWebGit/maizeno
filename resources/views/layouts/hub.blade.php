<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php
            $pageTitle = trim($__env->yieldContent('title', 'Back office'));
            $titleSuffix = $hubShop?->name ?? config('app.name');
        @endphp
        <title>{!! $pageTitle !!}@if (! str_contains(html_entity_decode($pageTitle, ENT_QUOTES), $titleSuffix)) · {{ $titleSuffix }}@endif</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="hub-theme min-h-screen bg-stone-100 text-stone-700 antialiased">
        @php
            $navState = fn (bool $active) => $active ? 'hub-nav-link hub-nav-link-active' : 'hub-nav-link';
        @endphp

        <div class="min-h-screen lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
            <aside class="border-b border-stone-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:border-r lg:border-b-0">
                <a href="{{ route('admin.dashboard') }}" class="flex h-14 items-center px-5 lg:border-b lg:border-stone-200">
                    @include('layouts.partials.brand', ['logoClass' => 'h-7'])
                </a>

                <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:gap-0 lg:overflow-x-visible lg:overflow-y-auto lg:px-0 lg:py-4" aria-label="Sezioni">
                    <a href="{{ route('admin.dashboard') }}" class="{{ $navState(request()->routeIs('admin.dashboard')) }}">Dashboard</a>
                    <a href="{{ route('admin.hub.products.index', array_filter(['shop' => $hubShop?->id])) }}" class="{{ $navState(request()->routeIs('admin.hub.products.*')) }}">
                        <span>Schede prodotto</span>
                        @if ($hubReviewCount > 0)
                            <span class="hub-nav-count" title="Schede da revisionare">{{ $hubReviewCount }}</span>
                        @endif
                    </a>

                    @if ($hubShop)
                        <p class="hub-nav-label">Catalogo</p>
                        <a href="{{ route('admin.hub.shops.categories.index', $hubShop) }}" class="{{ $navState(request()->routeIs('admin.hub.shops.categories.*')) }}">Categorie</a>
                        <a href="{{ route('admin.hub.shops.brands.index', $hubShop) }}" class="{{ $navState(request()->routeIs('admin.hub.shops.brands.*')) }}">Marche</a>
                    @endif

                    <p class="hub-nav-label">Impostazioni</p>
                    <a href="{{ route('admin.hub.shops.index') }}" class="{{ $navState(request()->routeIs('admin.hub.shops.index', 'admin.hub.shops.create', 'admin.hub.shops.edit')) }}">Negozi</a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $navState(request()->routeIs('admin.users.*')) }}">Utenti</a>
                </nav>

                <div class="hidden border-t border-stone-200 px-5 py-4 lg:block">
                    <p class="truncate text-sm font-medium text-stone-950">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-stone-500">{{ auth()->user()->email }}</p>
                </div>
            </aside>

            <div class="flex min-w-0 flex-col">
                <header class="flex min-h-14 flex-wrap items-center justify-between gap-x-6 gap-y-2 bg-stone-950 px-5 py-2 text-white lg:px-6">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-brand">{{ request()->routeIs('admin.hub.*') ? 'Revisione schede prodotto' : 'Area riservata' }}</p>
                        <h1 class="truncate text-base leading-tight font-bold">@yield('heading')</h1>
                    </div>
                    <div class="flex items-center gap-4 text-xs">
                        @if ($hubShop)
                            <span class="hidden border border-white/30 px-2 py-1 font-bold uppercase tracking-[0.08em] sm:inline">{{ $hubShop->name }} · {{ $hubShop->rewrites_sheets ? $hubShop->autonomy_level->label() : 'Sola lettura' }}</span>
                        @endif
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="font-bold uppercase tracking-[0.12em] hover:text-brand">Esci</button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 px-5 py-5 lg:px-6">
                    @if ($errors->has('review') || $errors->has('shop'))
                        <div class="mb-4 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ $errors->first('review') ?: $errors->first('shop') }}
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="mb-4 border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
