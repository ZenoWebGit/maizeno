@extends('layouts.guest')

@section('title', 'Accedi')

@section('content')
    @php
        $input = 'w-full border border-stone-950 bg-white px-4 py-3 text-sm text-stone-950 outline-none focus:ring-2 focus:ring-stone-950/10';
    @endphp

    <div class="mx-auto max-w-md">
        <h1 class="text-xl font-bold uppercase tracking-[0.2em] text-stone-950">Back office {{ config('app.name') }}</h1>
        <p class="mt-2 text-sm text-stone-500">Accedi con le credenziali amministratore.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-2 block text-sm font-medium text-stone-950">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ $input }}">
                @error('email')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-stone-950">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="{{ $input }}">
                @error('password')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="accent-stone-950">
                Ricordami
            </label>

            <button type="submit" class="hub-btn hub-btn-primary w-full py-3">Entra nel back office</button>
        </form>
    </div>
@endsection
