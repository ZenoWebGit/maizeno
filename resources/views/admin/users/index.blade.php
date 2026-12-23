@extends('layouts.hub')

@section('title', 'Utenti')
@section('heading', 'Utenti')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Gestisci gli account che possono accedere alla piattaforma.</p>
        <a href="{{ route('admin.users.create') }}" class="hub-btn hub-btn-primary">
            Nuovo utente
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nome</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Ruolo</th>
                        <th class="px-5 py-3 font-medium">Creato il</th>
                        <th class="px-5 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-t border-stone-100">
                            <td class="px-5 py-3 font-medium">{{ $user->name }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $user->email }}</td>
                            <td class="px-5 py-3">
                                <span class="hub-tag {{ $user->is_admin ? 'bg-stone-950 text-white' : 'bg-stone-100 text-stone-700' }}">
                                    {{ $user->is_admin ? 'Amministratore' : 'Utente' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-stone-600">{{ $user->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="hub-btn hub-btn-sm">Modifica</a>
                                    @can('delete', $user)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Eliminare questo utente?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="hub-btn hub-btn-sm hub-btn-danger">Elimina</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-stone-500">Nessun utente presente.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-stone-200 px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif
    </section>
@endsection
