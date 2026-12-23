@extends('layouts.hub')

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
            <button type="submit" class="hub-btn">Prova il collegamento</button>
        </form>
        <form method="POST" action="{{ route('admin.hub.shops.sync', $shop) }}">
            @csrf
            <button type="submit" class="hub-btn">Aggiorna i dizionari</button>
        </form>
        <form method="POST" action="{{ route('admin.hub.shops.import-catalog', $shop) }}">
            @csrf
            <button type="submit" class="hub-btn">Leggi gli esempi dal catalogo</button>
        </form>
        <a href="{{ route('admin.hub.shops.categories.index', $shop) }}" class="hub-btn">Categorie</a>
        <a href="{{ route('admin.hub.shops.brands.index', $shop) }}" class="hub-btn">Marche</a>
    </div>

    <form method="POST" action="{{ route('admin.hub.shops.update', $shop) }}" class="max-w-3xl rounded-2xl border border-stone-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.hub.shops.form')

        <p class="mt-5 text-sm text-stone-600">
            @if ($shop->knowledgeShop)
                Guida, note delle marche, etichette delle categorie ed esempi vengono da {{ $shop->knowledgeShop->name }}: quelli di questo negozio non vengono usati per scrivere.
            @endif
            Guida in uso: {{ $styleGuideVersion === 0 ? 'predefinita' : 'versione '.$styleGuideVersion }}.
            Dizionari aggiornati: {{ $shop->dictionaries_synced_at?->format('d/m/Y H:i') ?? 'mai' }}.
            Esempi dal catalogo: {{ $catalogExamples }} {{ $catalogExamples === 1 ? 'scheda' : 'schede' }}, ultima lettura {{ $shop->catalog_imported_at?->format('d/m/Y H:i') ?? 'mai' }}.
        </p>
        @if ($catalogImportError)
            <p class="mt-2 text-sm text-red-700">L'ultima lettura del catalogo non è riuscita: {{ $catalogImportError }}</p>
        @endif

        <div class="mt-6 flex gap-2">
            <button type="submit" class="hub-btn hub-btn-primary">Salva</button>
            <a href="{{ route('admin.hub.shops.index') }}" class="hub-btn">Torna ai negozi</a>
        </div>
    </form>
@endsection
