@extends('layouts.guest')

@section('title', 'Accedi')
@section('heading', 'Back office '.config('app.name'))

@section('content')
    @php
        $input = 'w-full border border-stone-300 bg-white px-3 py-2.5 text-sm text-stone-950 outline-none focus:border-stone-950 focus:ring-2 focus:ring-stone-950/10';
    @endphp

    <div>
        <p class="text-sm text-stone-600">Accedi con le credenziali amministratore.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-stone-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="{{ $input }}">
                @error('email')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-[0.08em] text-stone-700">Password</label>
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
