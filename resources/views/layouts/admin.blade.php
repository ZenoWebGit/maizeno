<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Back office') · {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-stone-100 text-stone-900 antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
            <aside class="bg-stone-950 text-stone-100">
                <div class="flex items-center justify-between px-5 py-5 lg:block">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400 font-semibold text-stone-950">M</span>
                        <span>
                            <span class="block text-sm font-semibold tracking-wide">{{ config('app.name') }}</span>
                            <span class="block text-xs text-stone-400">Back office</span>
                        </span>
                    </a>
                </div>
                <nav class="flex gap-2 overflow-x-auto px-4 pb-4 lg:flex-col lg:px-3">
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('admin.dashboard') ? 'bg-white/10 text-white' : 'text-stone-300 hover:bg-white/5 hover:text-white' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.hub.products.index') }}" class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('admin.hub.products.*') ? 'bg-white/10 text-white' : 'text-stone-300 hover:bg-white/5 hover:text-white' }}">
                        Schede prodotto
                    </a>
                    <a href="{{ route('admin.hub.shops.index') }}" class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('admin.hub.shops.*') ? 'bg-white/10 text-white' : 'text-stone-300 hover:bg-white/5 hover:text-white' }}">
                        Negozi
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg px-3 py-2 text-sm {{ request()->routeIs('admin.users.*') ? 'bg-white/10 text-white' : 'text-stone-300 hover:bg-white/5 hover:text-white' }}">
                        Utenti
                    </a>
                </nav>
            </aside>

            <div class="flex min-h-screen flex-col">
                <header class="flex items-center justify-between border-b border-stone-200 bg-white px-5 py-4">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Area riservata</p>
                        <h1 class="text-lg font-semibold">@yield('heading')</h1>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-stone-500">{{ auth()->user()->email }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium hover:bg-stone-50">
                                Esci
                            </button>
                        </form>
                    </div>
                </header>

                <main class="flex-1 px-5 py-6">
                    @if ($errors->has('review') || $errors->has('shop'))
                        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ $errors->first('review') ?: $errors->first('shop') }}
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
