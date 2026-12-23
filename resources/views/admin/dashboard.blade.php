@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Utenti registrati</p>
            <p class="mt-2 text-3xl font-semibold">{{ $usersCount }}</p>
        </article>
        <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-stone-500">Amministratori</p>
            <p class="mt-2 text-3xl font-semibold">{{ $adminsCount }}</p>
        </article>
    </div>

    <section class="mt-6 rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
            <h2 class="font-semibold">Ultimi utenti</h2>
            <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-amber-700 hover:text-amber-800">Gestisci utenti</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nome</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Ruolo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($latestUsers as $user)
                        <tr class="border-t border-stone-100">
                            <td class="px-5 py-3 font-medium">{{ $user->name }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $user->email }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $user->is_admin ? 'bg-amber-100 text-amber-800' : 'bg-stone-100 text-stone-700' }}">
                                    {{ $user->is_admin ? 'Amministratore' : 'Utente' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-stone-500">Nessun utente presente.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
