@extends('layouts.hub')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <a href="{{ route('admin.hub.products.index') }}" class="hub-stat {{ $work['review'] > 0 ? 'hub-stat-alert' : '' }} hover:bg-stone-50">
            <dt class="hub-stat-label">Schede da rivedere</dt>
            <dd class="hub-stat-value">{{ $work['review'] }}</dd>
        </a>
        <div class="hub-stat">
            <dt class="hub-stat-label">Rilevate oggi</dt>
            <dd class="hub-stat-value">{{ $work['detected'] }}</dd>
        </div>
        <div class="hub-stat">
            <dt class="hub-stat-label">Approvate oggi</dt>
            <dd class="hub-stat-value">{{ $work['approved'] }}</dd>
        </div>
        <a href="{{ route('admin.hub.products.index', ['filter' => 'errors']) }}" class="hub-stat {{ $work['errors'] > 0 ? 'hub-stat-alert' : '' }} hover:bg-stone-50">
            <dt class="hub-stat-label">Schede in errore</dt>
            <dd class="hub-stat-value">{{ $work['errors'] }}</dd>
        </a>
    </dl>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <section class="border border-stone-200 bg-white">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-3">
                <h2 class="hub-heading">Negozi</h2>
                <a href="{{ route('admin.hub.shops.index') }}" class="hub-btn hub-btn-sm">Gestisci negozi</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-stone-50 text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Negozio</th>
                            <th class="px-5 py-3 font-medium">Livello</th>
                            <th class="px-5 py-3 font-medium">Stato</th>
                            <th class="px-5 py-3 font-medium">Schede</th>
                            <th class="px-5 py-3 font-medium">Ultima lettura</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shops as $shop)
                            <tr class="border-t border-stone-100">
                                <td class="px-5 py-3 font-medium">
                                    <a href="{{ route('admin.hub.products.index', ['shop' => $shop->id]) }}" class="hover:underline">{{ $shop->name }}</a>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">{{ $shop->autonomy_level->label() }}</td>
                                <td class="px-5 py-3">@include('admin.hub.shops.status', ['shop' => $shop])</td>
                                <td class="px-5 py-3 tabular-nums">{{ $shop->products_count }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-stone-600">{{ $shop->last_polled_at?->format('d/m/Y H:i') ?? 'mai' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-stone-500">Nessun negozio collegato.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="border border-stone-200 bg-white">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-3">
            <h2 class="hub-heading">Utenti · {{ $usersCount }}, di cui {{ $adminsCount }} amministratori</h2>
            <a href="{{ route('admin.users.index') }}" class="hub-btn hub-btn-sm">Gestisci utenti</a>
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
                                <span class="hub-tag {{ $user->is_admin ? 'bg-stone-950 text-white' : 'bg-stone-100 text-stone-700' }}">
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
    </div>
@endsection
