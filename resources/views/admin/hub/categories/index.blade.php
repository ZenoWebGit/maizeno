@extends('layouts.hub')

@section('title', 'Categorie · '.$shop->name)
@section('heading', 'Categorie di '.$shop->name)

@section('content')
    <p class="mb-5 max-w-3xl text-sm text-stone-600">
        Il sistema assegna solo le categorie segnate come secondarie stabili. Quelle da classificare non vengono mai proposte finché qualcuno non le etichetta.
    </p>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-x-6 gap-y-2">
            @foreach (\App\Enums\CategoryLabel::cases() as $case)
                <a href="{{ route('admin.hub.shops.categories.index', [$shop, 'label' => $case->value]) }}"
                    class="hub-tab {{ $label === $case ? 'hub-tab-active' : '' }}">
                    {{ $case->label() }} <span class="tabular-nums">({{ $counts[$case->value] ?? 0 }})</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.hub.shops.categories.index', $shop) }}" class="flex items-center gap-2">
            <input type="hidden" name="label" value="{{ $label?->value }}">
            <label for="q" class="sr-only">Cerca per nome</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cerca per nome" class="hub-select">
            <button type="submit" class="hub-btn hub-btn-sm">Cerca</button>
        </form>
    </div>

    <form method="POST" action="{{ route('admin.hub.shops.categories.update', $shop) }}">
        @csrf
        @method('PATCH')

        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-stone-50 text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Categoria</th>
                            <th class="px-5 py-3 font-medium">Percorso</th>
                            <th class="px-5 py-3 font-medium">Schede nel catalogo</th>
                            <th class="px-5 py-3 font-medium">Etichetta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr class="border-t border-stone-100">
                                <td class="px-5 py-3 font-medium">{{ $category->name }} <span class="font-normal text-stone-500">· {{ $category->external_id }}</span></td>
                                <td class="px-5 py-3 text-stone-600">{{ $category->path ?? '—' }}</td>
                                <td class="px-5 py-3 tabular-nums text-stone-600">{{ $category->catalog_sheets_count ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <label for="label-{{ $category->external_id }}" class="sr-only">Etichetta di {{ $category->name }}</label>
                                    <select id="label-{{ $category->external_id }}" name="labels[{{ $category->external_id }}]" class="hub-select">
                                        @foreach (\App\Enums\CategoryLabel::cases() as $case)
                                            <option value="{{ $case->value }}" @selected($category->label === $case)>{{ $case->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-stone-500">Nessuna categoria in questa vista.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($categories->hasPages())
                <div class="border-t border-stone-200 px-5 py-4">
                    {{ $categories->links() }}
                </div>
            @endif
        </section>

        @if ($categories->isNotEmpty())
            <button type="submit" class="mt-5 hub-btn hub-btn-primary">Salva le etichette di questa pagina</button>
        @endif
    </form>
@endsection
