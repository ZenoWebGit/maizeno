@extends('layouts.admin')

@section('title', 'Marche · '.$shop->name)
@section('heading', 'Marche di '.$shop->name)

@section('content')
    <p class="mb-5 max-w-3xl text-sm text-stone-600">
        Per ogni marca: i siti su cui cercare i dati tecnici e le note per chi scrive. Senza un sito ufficiale il sistema non cerca online e segnala i dati da verificare.
    </p>

    <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-stone-50 text-stone-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Marca</th>
                        <th class="px-5 py-3 font-medium">Siti ufficiali</th>
                        <th class="px-5 py-3 font-medium">Livello</th>
                        <th class="px-5 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($brands as $brand)
                        <tr class="border-t border-stone-100">
                            <td class="px-5 py-3 font-medium">{{ $brand->name }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ implode(', ', $brand->official_domains ?? []) ?: 'nessuno' }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $brand->autonomy_level === null ? 'come il negozio' : \App\Enums\AutonomyLevel::from($brand->autonomy_level)->label() }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('admin.hub.shops.brands.edit', [$shop, $brand]) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Modifica</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-stone-500">Nessuna marca: aggiorna i dizionari del negozio.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($brands->hasPages())
            <div class="border-t border-stone-200 px-5 py-4">
                {{ $brands->links() }}
            </div>
        @endif
    </section>
@endsection
