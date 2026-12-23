@extends('layouts.admin')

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
    <dl class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (['detected' => 'Rilevati oggi', 'processed' => 'Elaborati oggi', 'review' => 'Da rivedere', 'approved' => 'Approvati oggi'] as $key => $label)
            <div class="rounded-2xl border border-stone-200 bg-white px-5 py-4 shadow-sm">
                <dt class="text-sm text-stone-500">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $counters[$key] }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-2">
            @foreach ($filters as $key => $label)
                <a href="{{ route('admin.hub.products.index', array_filter(['filter' => $key, 'shop' => $shopId, 'brand' => $brand])) }}"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium {{ $filter === $key ? 'bg-stone-950 text-white' : 'border border-stone-300 bg-white hover:bg-stone-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.hub.products.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <label for="shop" class="sr-only">Negozio</label>
            <select id="shop" name="shop" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                <option value="">Tutti i negozi</option>
                @foreach ($shops as $shop)
                    <option value="{{ $shop->id }}" @selected($shopId === $shop->id)>{{ $shop->name }}</option>
                @endforeach
            </select>
            <label for="brand" class="sr-only">Marca</label>
            <select id="brand" name="brand" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                <option value="">Tutte le marche</option>
                @foreach ($brands as $option)
                    <option value="{{ $option }}" @selected($brand === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-stone-50">Filtra</button>
        </form>
    </div>

    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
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
                                    <img src="{{ $product->firstImageUrl() }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="h-14 w-14 rounded-lg border border-stone-200 object-cover">
                                @else
                                    <span class="flex h-14 w-14 items-center justify-center rounded-lg border border-dashed border-stone-300 text-xs text-stone-400">Nessuna</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-medium">{{ $product->reference ?? '—' }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $product->brand ?? '—' }}</td>
                            <td class="max-w-xs px-5 py-3">
                                <a href="{{ route('admin.hub.products.show', $product) }}" class="font-medium hover:underline">
                                    {{ $product->latestProposal?->fields['name'] ?? $product->rawName() ?? 'Prodotto '.$product->external_id }}
                                </a>
                                <p class="text-xs text-stone-500">{{ $product->shop->name }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $product->status->badgeClasses() }}">{{ $product->status->label() }}</span>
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
                                    <a href="{{ route('admin.hub.products.show', $product) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Apri</a>
                                    @if ($product->shop->backOfficeProductUrl($product->external_id))
                                        <a href="{{ $product->shop->backOfficeProductUrl($product->external_id) }}" target="_blank" rel="noopener noreferrer" class="whitespace-nowrap rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Back office</a>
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
