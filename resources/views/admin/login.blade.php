@extends('layouts.guest')

@section('title', 'Accedi')

@section('content')
    <div class="rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl backdrop-blur">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-400 text-lg font-semibold text-stone-950">M</div>
            <h1 class="text-2xl font-semibold">Back office {{ config('app.name') }}</h1>
            <p class="mt-2 text-sm text-stone-300">Accedi con le credenziali amministratore.</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-2 block text-sm font-medium text-stone-200">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    class="w-full rounded-xl border border-white/10 bg-stone-900 px-4 py-3 text-sm text-white outline-none ring-amber-400/0 transition focus:border-amber-400 focus:ring-4 focus:ring-amber-400/20">
                @error('email')
                    <p class="mt-2 text-sm text-amber-300">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-stone-200">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    class="w-full rounded-xl border border-white/10 bg-stone-900 px-4 py-3 text-sm text-white outline-none ring-amber-400/0 transition focus:border-amber-400 focus:ring-4 focus:ring-amber-400/20">
                @error('password')
                    <p class="mt-2 text-sm text-amber-300">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-stone-300">
                <input type="checkbox" name="remember" value="1" class="rounded border-white/20 bg-stone-900 text-amber-400 focus:ring-amber-400">
                Ricordami
            </label>

            <button type="submit" class="w-full rounded-xl bg-amber-400 px-4 py-3 text-sm font-semibold text-stone-950 transition hover:bg-amber-300">
                Entra nel back office
            </button>
        </form>
    </div>
@endsection
