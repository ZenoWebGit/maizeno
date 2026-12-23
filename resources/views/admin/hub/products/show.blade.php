@extends('layouts.admin')

@section('title', $product->reference ?? 'Prodotto')
@section('heading', 'Scheda '.($product->reference ?? $product->external_id))

@php
    $fields = $proposal?->fields ?? [];
    $reviewable = $proposal !== null && $product->status->isAwaitingReview();
    $writes = $product->shop->autonomy_level->writesToShop();
    $selectedCategories = array_map('intval', old('secondary_category_ids', $fields['secondary_category_ids'] ?? []));
    $input = 'w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/15';
    $factLabels = [
        'composition' => 'Composizione', 'lining' => 'Fodera', 'padding' => 'Imbottitura', 'weight' => 'Pesantezza',
        'fit' => 'Vestibilità', 'closure' => 'Chiusura', 'pockets' => 'Tasche', 'collar' => 'Collo', 'logo' => 'Logo',
        'details' => 'Dettagli', 'dimensions' => 'Dimensioni', 'model_name' => 'Modello', 'line' => 'Linea',
    ];
@endphp

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <a href="{{ route('admin.hub.products.index') }}" class="text-stone-600 hover:underline">← Tutte le schede</a>
            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $product->status->badgeClasses() }}">{{ $product->status->label() }}</span>
            <span class="text-stone-600">{{ $product->shop->name }} · {{ $product->brand ?? 'marca non indicata' }}</span>
            @if ($product->score !== null)
                <span class="font-medium tabular-nums">Punteggio {{ $product->score }}/100</span>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($product->shop->backOfficeProductUrl($product->external_id))
                <a href="{{ $product->shop->backOfficeProductUrl($product->external_id) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">Apri nel back office</a>
            @endif
            @unless (in_array($product->status, [\App\Enums\ProductStatus::Queued, \App\Enums\ProductStatus::Processing], true))
                <form method="POST" action="{{ route('admin.hub.products.process', $product) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-medium hover:bg-stone-50">{{ $proposal ? 'Rielabora' : 'Elabora ora' }}</button>
                </form>
            @endunless
        </div>
    </div>

    @unless ($writes)
        <p class="mb-5 rounded-xl border border-stone-200 bg-white px-4 py-3 text-sm text-stone-700">
            Questo negozio è in simulazione: la proposta resta qui e sul negozio non viene scritto nulla, nemmeno approvando.
        </p>
    @endunless

    @if ($product->needs_garment_check || ($proposal?->doubts ?? []) !== [] || ($proposal?->issues ?? []) !== [])
        <section class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <h2 class="font-semibold">Da guardare prima di approvare</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @if ($product->needs_garment_check)
                    <li>Un dato non si trova online: va verificato con il capo in mano.</li>
                @endif
                @foreach ($proposal?->doubts ?? [] as $doubt)
                    <li>{{ $doubt['question'] }}</li>
                @endforeach
                @foreach ($proposal?->issues ?? [] as $issue)
                    <li @class(['font-medium' => $issue['severity'] === 'blocking'])>{{ $issue['message'] }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Dati arrivati dal gestionale</h2>

            @if ($product->firstImageUrl())
                <div class="mt-4 flex gap-2 overflow-x-auto">
                    @foreach (array_slice(data_get($product->snapshot, 'images', []), 0, 6) as $image)
                        <img src="{{ $image['url'] }}" alt="" loading="lazy" referrerpolicy="no-referrer" class="h-28 w-28 shrink-0 rounded-lg border border-stone-200 object-cover">
                    @endforeach
                </div>
            @endif

            <dl class="mt-4 space-y-4 text-sm">
                <div>
                    <dt class="text-stone-500">Nome</dt>
                    <dd class="mt-1">{{ data_get($product->snapshot, 'texts.name', '—') }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Riepilogo</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ trim(strip_tags(str_replace(['</p>', '<br>', '<br />'], "\n", (string) data_get($product->snapshot, 'texts.description_short')))) ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Descrizione</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ trim(strip_tags(str_replace(['</p>', '<br>', '<br />'], "\n", (string) data_get($product->snapshot, 'texts.description')))) ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Meta titolo (non si tocca)</dt>
                    <dd class="mt-1">{{ data_get($product->snapshot, 'texts.meta_title') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Categoria principale (non si tocca)</dt>
                    <dd class="mt-1">{{ data_get($product->snapshot, 'default_category.name', '—') }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Categorie già presenti</dt>
                    <dd class="mt-1">{{ collect(data_get($product->snapshot, 'categories', []))->pluck('name')->implode(', ') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">Specifiche</dt>
                    <dd class="mt-1">
                        @forelse (data_get($product->snapshot, 'features', []) as $feature)
                            <p>{{ $feature['name'] }}: {{ $feature['value'] }}</p>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-stone-500">Varianti</dt>
                    <dd class="mt-1">
                        @forelse (data_get($product->snapshot, 'attributes', []) as $group => $values)
                            <p>{{ $group }}: {{ implode(', ', (array) $values) }}</p>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
            </dl>

            @if (($proposal?->facts ?? []) !== [])
                <h3 class="mt-6 text-sm font-semibold">Dati trovati, con la fonte</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($proposal->facts as $fact)
                        <li>
                            <span class="font-medium">{{ $factLabels[$fact['key']] ?? $fact['key'] }}:</span> {{ $fact['value'] }}
                            @if (($fact['certainty'] ?? null) === 'probable')
                                <span class="text-amber-800">(probabile)</span>
                            @endif
                            <a href="{{ $fact['source_url'] }}" target="_blank" rel="noopener noreferrer" class="block truncate text-xs text-stone-500 underline">{{ $fact['source_url'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @elseif ($proposal)
                <p class="mt-6 text-sm text-stone-600">Nessuna fonte ufficiale trovata per questo prodotto.</p>
            @endif
        </section>

        <section class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold">Proposta{{ $proposal ? ' · versione '.$proposal->version : '' }}</h2>

            @if ($proposal === null)
                <p class="mt-4 text-sm text-stone-600">
                    @if ($product->status === \App\Enums\ProductStatus::Error)
                        L'ultima elaborazione non è riuscita: {{ $lastRun?->error ?? 'motivo non registrato' }}
                    @else
                        Non c'è ancora una proposta per questo prodotto.
                    @endif
                </p>
            @else
                <form id="review-form" method="POST" action="{{ route('admin.hub.products.approve', $product) }}" class="mt-4 grid gap-5">
                    @csrf
                    <input type="hidden" name="seconds_spent" value="" data-seconds>

                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium">Nome</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $fields['name'] ?? '') }}" required @disabled(! $reviewable) class="{{ $input }}">
                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="summary" class="mb-2 block text-sm font-medium">Riepilogo, una riga per caratteristica</label>
                        <textarea id="summary" name="summary" rows="8" required @disabled(! $reviewable) class="{{ $input }}">{{ old('summary', implode("\n", $fields['summary_lines'] ?? [])) }}</textarea>
                        @error('summary')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-medium">Descrizione <span class="font-normal text-stone-500" data-count-for="description"></span></label>
                        <textarea id="description" name="description" rows="10" required @disabled(! $reviewable) class="{{ $input }}">{{ old('description', $fields['description'] ?? '') }}</textarea>
                        @error('description')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="meta_description" class="mb-2 block text-sm font-medium">Meta descrizione <span class="font-normal text-stone-500" data-count-for="meta_description"></span></label>
                        <textarea id="meta_description" name="meta_description" rows="3" required @disabled(! $reviewable) class="{{ $input }}">{{ old('meta_description', $fields['meta_description'] ?? '') }}</textarea>
                        @error('meta_description')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset>
                        <legend class="mb-2 text-sm font-medium">Categorie secondarie</legend>
                        @if ($categories->isEmpty())
                            <p class="text-sm text-stone-600">Nessuna categoria stabile classificata per questo negozio.</p>
                        @else
                            <div class="max-h-56 overflow-y-auto rounded-xl border border-stone-300 p-3">
                                @foreach ($categories->sortByDesc(fn ($category) => in_array($category->external_id, $selectedCategories, true)) as $category)
                                    <label class="flex items-center gap-2 py-1 text-sm">
                                        <input type="checkbox" name="secondary_category_ids[]" value="{{ $category->external_id }}" @checked(in_array($category->external_id, $selectedCategories, true)) @disabled(! $reviewable)>
                                        {{ $category->name }}
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>

                    @if ($reviewable)
                        <div class="flex flex-wrap gap-2">
                            @if ($writes)
                                <button type="submit" name="activate" value="1" data-primary class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Approva e attiva</button>
                                <button type="submit" name="activate" value="0" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Approva senza attivare</button>
                            @else
                                <button type="submit" name="activate" value="0" data-primary class="rounded-lg bg-stone-950 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">Approva la proposta</button>
                            @endif
                        </div>
                        <p class="text-xs text-stone-500">Ctrl+Invio (Cmd+Invio su Mac) approva con il primo pulsante.</p>
                    @endif
                </form>

                @if ($reviewable)
                    <form method="POST" action="{{ route('admin.hub.products.send-back', $product) }}" class="mt-6 border-t border-stone-200 pt-5">
                        @csrf
                        <input type="hidden" name="seconds_spent" value="" data-seconds>
                        <label for="note" class="mb-2 block text-sm font-medium">Rimanda con una nota</label>
                        <textarea id="note" name="note" rows="3" class="{{ $input }}">{{ old('note') }}</textarea>
                        @error('note')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="mt-3 rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Rimanda</button>
                    </form>
                @endif

                @if ($writes && $proposal->applied_at)
                    <form method="POST" action="{{ route('admin.hub.products.restore', $product) }}" class="mt-6 border-t border-stone-200 pt-5" onsubmit="return confirm('Rimettere sul negozio i testi originali di questo prodotto?')">
                        @csrf
                        <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Ripristina l'originale</button>
                    </form>
                @endif
            @endif
        </section>
    </div>

    @if ($proposal && $proposal->reviews->isNotEmpty())
        <section class="mt-5 rounded-2xl border border-stone-200 bg-white p-5 text-sm shadow-sm">
            <h2 class="text-base font-semibold">Revisioni</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($proposal->reviews->sortByDesc('id') as $review)
                    <li>
                        <span class="font-medium">{{ $review->action->label() }}</span>
                        · {{ $review->user?->name ?? 'sistema' }} · {{ $review->created_at->format('d/m/Y H:i') }}
                        @if ($review->changes)
                            · campi corretti: {{ implode(', ', array_keys($review->changes)) }}
                        @endif
                        @if ($review->note)
                            <p class="text-stone-600">{{ $review->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <script>
        (() => {
            const openedAt = Date.now();
            const form = document.getElementById('review-form');

            document.querySelectorAll('form').forEach((element) => {
                element.addEventListener('submit', () => {
                    element.querySelectorAll('[data-seconds]').forEach((field) => {
                        field.value = Math.round((Date.now() - openedAt) / 1000);
                    });
                });
            });

            document.querySelectorAll('[data-count-for]').forEach((counter) => {
                const field = document.getElementById(counter.dataset.countFor);
                const update = () => { counter.textContent = `(${field.value.trim().length} caratteri)`; };
                field.addEventListener('input', update);
                update();
            });

            document.addEventListener('keydown', (event) => {
                const primary = form?.querySelector('[data-primary]');
                if (primary && event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    form.requestSubmit(primary);
                }
            });
        })();
    </script>
@endsection
