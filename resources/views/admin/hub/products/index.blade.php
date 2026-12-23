@extends('layouts.hub')

@section('title', 'Schede prodotto')
@section('heading', 'Schede prodotto')

@php
    $filters = [
        'review' => 'Da revisionare',
        'today' => 'Oggi',
        'low_score' => 'Punteggio basso',
        'garment' => 'Da verificare con il capo',
        'working' => 'In lavorazione',
        'errors' => 'Errori',
        'approved' => 'Approvate',
        'all' => 'Tutte',
    ];
@endphp

@section('content')
    <dl class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (['detected' => 'Rilevati oggi', 'processed' => 'Elaborati oggi', 'review' => 'Da rivedere', 'approved' => 'Approvati oggi'] as $key => $label)
            <div class="hub-stat {{ $key === 'review' && $counters[$key] > 0 ? 'hub-stat-alert' : '' }}">
                <dt class="hub-stat-label">{{ $label }}</dt>
                <dd class="hub-stat-value">{{ $counters[$key] }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="overflow-hidden border border-stone-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-b border-stone-200 px-4">
            <nav class="flex gap-x-5 overflow-x-auto" aria-label="Viste">
                @foreach ($filters as $key => $label)
                    <a href="{{ route('admin.hub.products.index', array_filter(['filter' => $key, 'shop' => $shopId, 'brand' => $brand])) }}"
                        class="hub-tab {{ $filter === $key ? 'hub-tab-active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.hub.products.index') }}" class="flex flex-wrap items-center gap-2 py-2">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <label for="shop" class="sr-only">Negozio</label>
                <select id="shop" name="shop" class="hub-select">
                    <option value="">Tutti i negozi</option>
                    @foreach ($shops as $shop)
                        <option value="{{ $shop->id }}" @selected($shopId === $shop->id)>{{ $shop->name }}</option>
                    @endforeach
                </select>
                <label for="brand" class="sr-only">Marca</label>
                <select id="brand" name="brand" class="hub-select">
                    <option value="">Tutte le marche</option>
                    @foreach ($brands as $option)
                        <option value="{{ $option }}" @selected($brand === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <button type="submit" class="hub-btn hub-btn-sm">Filtra</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Foto</th>
                        <th class="px-5 py-3 font-medium">Codice</th>
                        <th class="px-5 py-3 font-medium">Marca</th>
                        <th class="px-5 py-3 font-medium">Nome proposto</th>
                        <th class="px-5 py-3 font-medium">Stato</th>
                        <th class="px-5 py-3 font-medium">Punteggio</th>
                        <th class="px-5 py-3 font-medium">Motivi</th>
                        <th class="px-5 py-3 font-medium">Rilevato il</th>
                        <th class="px-5 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="border-t border-stone-100 align-top">
                            <td class="px-5 py-3">
                                @if ($product->firstImageUrl())
                                    <img src="{{ $product->firstImageUrl() }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="h-11 w-11 border border-stone-200 object-cover">
                                @else
                                    <span class="flex h-11 w-11 items-center justify-center border border-dashed border-stone-300 text-[10px] text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-medium">{{ $product->reference ?? '—' }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $product->brand ?? '—' }}</td>
                            <td class="max-w-xs min-w-56 px-5 py-3">
                                <a href="{{ route('admin.hub.products.show', $product) }}" class="font-medium hover:underline">
                                    {{ $product->latestProposal?->fields['name'] ?? $product->rawName() ?? 'Prodotto '.$product->external_id }}
                                </a>
                                <p class="text-xs text-stone-500">{{ $product->shop->name }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="hub-tag {{ $product->status->badgeClasses() }}">{{ $product->status->label() }}</span>
                            </td>
                            <td class="px-5 py-3 tabular-nums">{{ $product->score ?? '—' }}</td>
                            <td class="max-w-sm px-5 py-3 text-stone-600">
                                @if ($product->needs_garment_check)
                                    <p class="font-medium text-amber-800">Da verificare con il capo in mano</p>
                                @endif
                                @foreach (array_slice($product->reasons ?? [], 0, 3) as $reason)
                                    <p>{{ $reason }}</p>
                                @endforeach
                                @if (count($product->reasons ?? []) > 3)
                                    <p class="text-xs text-stone-500">e altri {{ count($product->reasons) - 3 }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-stone-600">{{ $product->detected_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.hub.products.show', $product) }}" class="hub-btn hub-btn-sm">Apri</a>
                                    @if ($product->shop->backOfficeProductUrl($product->external_id))
                                        <a href="{{ $product->shop->backOfficeProductUrl($product->external_id) }}" target="_blank" rel="noopener noreferrer" class="hub-btn hub-btn-sm">Back office</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-8 text-center text-stone-500">Nessun prodotto in questa vista.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="border-t border-stone-200 px-5 py-4">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
