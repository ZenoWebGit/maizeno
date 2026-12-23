@extends('layouts.admin')

@section('title', 'Negozi')
@section('heading', 'Negozi')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-stone-600">I negozi collegati all'hub, con il loro livello di autonomia.</p>
        <a href="{{ route('admin.hub.shops.create') }}" class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
            Nuovo negozio
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Negozio</th>
                        <th class="px-5 py-3 font-medium">Livello</th>
                        <th class="px-5 py-3 font-medium">Stato</th>
                        <th class="px-5 py-3 font-medium">Prodotti seguiti</th>
                        <th class="px-5 py-3 font-medium">Ultima lettura</th>
                        <th class="px-5 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shops as $shop)
                        <tr class="border-t border-stone-100 align-top">
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $shop->name }}</p>
                                <p class="text-xs text-stone-500">{{ $shop->base_url }}</p>
                            </td>
                            <td class="px-5 py-3">{{ $shop->autonomy_level->label() }}</td>
                            <td class="px-5 py-3">
                                @if (! $shop->is_active)
                                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700">Spento</span>
                                @elseif ($shop->is_paused)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800">In pausa</span>
                                @elseif (! $shop->hasSecret())
                                    <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800">Senza segreto</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800">Attivo</span>
                                @endif
                                @if ($shop->last_error)
                                    <p class="mt-2 max-w-xs text-xs text-red-700">{{ $shop->last_error }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 tabular-nums">{{ $shop->products_count }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $shop->last_polled_at?->format('d/m/Y H:i') ?? 'mai' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a href="{{ route('admin.hub.products.index', ['shop' => $shop->id]) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Schede</a>
                                    <a href="{{ route('admin.hub.shops.categories.index', $shop) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Categorie</a>
                                    <a href="{{ route('admin.hub.shops.brands.index', $shop) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Marche</a>
                                    <a href="{{ route('admin.hub.shops.edit', $shop) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Modifica</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-stone-500">Nessun negozio collegato.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
