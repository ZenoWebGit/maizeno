@extends('layouts.admin')

@section('title', $shop->name)
@section('heading', $shop->name)

@section('content')
    @if (session('generated_secret'))
        <section class="mb-5 max-w-3xl rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <h2 class="font-semibold">Segreto condiviso: copialo ora</h2>
            <p class="mt-1">Va incollato nella configurazione del modulo sul negozio. Non verrà più mostrato.</p>
            <code class="mt-3 block select-all break-all rounded-lg border border-amber-200 bg-white px-3 py-2">{{ session('generated_secret') }}</code>
        </section>
    @endif

    <div class="mb-5 flex max-w-3xl flex-wrap gap-2">
        <form method="POST" action="{{ route('admin.hub.shops.check', $shop) }}">
            @csrf
            <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">Prova il collegamento</button>
        </form>
        <form method="POST" action="{{ route('admin.hub.shops.sync', $shop) }}">
            @csrf
            <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">Aggiorna i dizionari</button>
        </form>
        <a href="{{ route('admin.hub.shops.categories.index', $shop) }}" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">Categorie</a>
        <a href="{{ route('admin.hub.shops.brands.index', $shop) }}" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">Marche</a>
    </div>

    <form method="POST" action="{{ route('admin.hub.shops.update', $shop) }}" class="max-w-3xl rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.hub.shops.form')

        <p class="mt-5 text-sm text-stone-600">
            Guida in uso: {{ $styleGuideVersion === 0 ? 'predefinita' : 'versione '.$styleGuideVersion }}.
            Dizionari aggiornati: {{ $shop->dictionaries_synced_at?->format('d/m/Y H:i') ?? 'mai' }}.
        </p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Salva</button>
            <a href="{{ route('admin.hub.shops.index') }}" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Torna ai negozi</a>
        </div>
    </form>
@endsection
