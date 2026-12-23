@php
    $input = 'w-full rounded-xl border border-stone-300 px-4 py-3 text-sm outline-none focus:border-stone-950 focus:ring-2 focus:ring-stone-950/10';
    $level = old('autonomy_level', $shop->autonomy_level?->value ?? 0);
@endphp

<div class="grid gap-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="mb-2 block text-sm font-medium">Nome</label>
            <input id="name" name="name" type="text" value="{{ old('name', $shop->name) }}" required class="{{ $input }}">
            @error('name')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="slug" class="mb-2 block text-sm font-medium">Slug</label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $shop->slug) }}" required class="{{ $input }}">
            @error('slug')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="base_url" class="mb-2 block text-sm font-medium">Indirizzo del negozio</label>
        <input id="base_url" name="base_url" type="url" value="{{ old('base_url', $shop->base_url) }}" placeholder="https://" required class="{{ $input }}">
        @error('base_url')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="admin_url" class="mb-2 block text-sm font-medium">Indirizzo del back office, per il collegamento alle schede</label>
        <input id="admin_url" name="admin_url" type="url" value="{{ old('admin_url', $shop->admin_url) }}" placeholder="https://" class="{{ $input }}">
        @error('admin_url')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="logo_url" class="mb-2 block text-sm font-medium">Indirizzo del logo</label>
        <input id="logo_url" name="logo_url" type="url" value="{{ old('logo_url', $shop->logo_url) }}" placeholder="https://" class="{{ $input }}">
        <p class="mt-2 text-xs text-stone-500">L'immagine compare in testata nelle pagine di questo negozio. Vuoto: compare il nome.</p>
        @error('logo_url')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="language_id" class="mb-2 block text-sm font-medium">Identificativo della lingua</label>
            <input id="language_id" name="language_id" type="number" min="1" value="{{ old('language_id', $shop->language_id) }}" required class="{{ $input }}">
            @error('language_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="spec_feature_name" class="mb-2 block text-sm font-medium">Specifica che ripete le categorie</label>
            <input id="spec_feature_name" name="spec_feature_name" type="text" value="{{ old('spec_feature_name', $shop->spec_feature_name) }}" class="{{ $input }}">
        </div>
        <div>
            <label for="daily_token_limit" class="mb-2 block text-sm font-medium">Tetto giornaliero di token</label>
            <input id="daily_token_limit" name="daily_token_limit" type="number" min="1" value="{{ old('daily_token_limit', $shop->daily_token_limit) }}" class="{{ $input }}">
            @error('daily_token_limit')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="knowledge_shop_id" class="mb-2 block text-sm font-medium">Dizionario ed esempi</label>
        <select id="knowledge_shop_id" name="knowledge_shop_id" class="{{ $input }}">
            <option value="">Di questo negozio</option>
            @foreach ($knowledgeShops as $option)
                <option value="{{ $option->id }}" @selected((string) old('knowledge_shop_id', $shop->knowledge_shop_id) === (string) $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        <p class="mt-2 text-xs text-stone-500">Per una copia di prova scegli il negozio vero: guida di scrittura, note delle marche, etichette delle categorie ed esempi vengono da lì, così la copia scrive come il negozio vero. Tra le categorie restano solo quelle che esistono anche su questo negozio.</p>
        @error('knowledge_shop_id')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <fieldset>
        <legend class="mb-2 text-sm font-medium">Livello di autonomia</legend>
        <div class="grid gap-2">
            @foreach (\App\Enums\AutonomyLevel::cases() as $case)
                <label class="flex items-start gap-3 rounded-xl border border-stone-300 px-4 py-3 text-sm">
                    <input type="radio" name="autonomy_level" value="{{ $case->value }}" @checked((int) $level === $case->value) class="mt-1">
                    <span>
                        <span class="block font-medium">{{ $case->label() }}</span>
                        <span class="block text-stone-600">{{ $case->description() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('autonomy_level')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="grid gap-2">
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $shop->is_active))>
            Negozio collegato
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_paused" value="0">
            <input type="checkbox" name="is_paused" value="1" @checked(old('is_paused', $shop->is_paused))>
            In pausa: non legge eventi e non elabora
        </label>
        <label class="flex items-start gap-2 text-sm">
            <input type="hidden" name="rewrites_sheets" value="0">
            <input type="checkbox" name="rewrites_sheets" value="1" class="mt-1" @checked(old('rewrites_sheets', $shop->rewrites_sheets))>
            <span>
                Riscrive le schede
                <span class="block text-xs text-stone-500">Spento: l'hub legge i prodotti nuovi e ne conserva i dati, senza produrre schede e senza chiamare Claude. All'accensione i prodotti già letti entrano in lavorazione.</span>
            </span>
        </label>
        @if ($shop->exists)
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="regenerate_secret" value="0">
                <input type="checkbox" name="regenerate_secret" value="1">
                Genera un nuovo segreto condiviso (quello attuale smette di valere)
            </label>
        @endif
    </div>

    <div>
        <label for="style_guide" class="mb-2 block text-sm font-medium">Guida di scrittura del negozio</label>
        <textarea id="style_guide" name="style_guide" rows="14" class="{{ $input }}">{{ old('style_guide', $styleGuide) }}</textarea>
        <p class="mt-2 text-xs text-stone-500">Vuota: vale la guida predefinita. Ogni modifica crea una nuova versione, le precedenti restano salvate.</p>
        @error('style_guide')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
