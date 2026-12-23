@php
    $user = $user ?? null;
@endphp

<div class="grid gap-5">
    <div>
        <label for="name" class="mb-2 block text-sm font-medium">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" required
            class="w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15">
        @error('name')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="mb-2 block text-sm font-medium">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required
            class="w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15">
        @error('email')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="mb-2 block text-sm font-medium">Password {{ $user ? '(lascia vuoto per non cambiarla)' : '' }}</label>
        <input id="password" name="password" type="password" {{ $user ? '' : 'required' }}
            class="w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15">
        @error('password')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-2 block text-sm font-medium">Conferma password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" {{ $user ? '' : 'required' }}
            class="w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_admin" value="0">
        <input type="checkbox" name="is_admin" value="1" class="rounded border-stone-300 text-amber-500 focus:ring-amber-500" @checked(old('is_admin', $user?->is_admin))>
        Amministratore del back office
    </label>
    @error('is_admin')
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
