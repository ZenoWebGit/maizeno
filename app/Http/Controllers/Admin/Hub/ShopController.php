<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hub\SaveShopRequest;
use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Pipeline\PromptBuilder;
use App\Hub\Sync\DictionarySync;
use App\Jobs\ImportCatalog;
use App\Models\AuditLog;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ShopController extends Controller
{
    public function index(): View
    {
        return view('admin.hub.shops.index', [
            'shops' => Shop::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.hub.shops.create', [
            'shop' => $shop = new Shop(['language_id' => 1, 'is_active' => true]),
            'styleGuide' => '',
            'knowledgeShops' => $this->knowledgeShops($shop),
        ]);
    }

    public function store(SaveShopRequest $request): RedirectResponse
    {
        $secret = Str::random(64);

        $shop = Shop::query()->create([
            ...$this->attributes($request),
            'platform' => 'prestashop',
            'secret' => $secret,
        ]);

        $this->saveStyleGuide($request, $shop);
        AuditLog::record('shop_created', shop: $shop, user: $request->user());

        return redirect()
            ->route('admin.hub.shops.edit', $shop)
            ->with('status', 'Negozio creato.')
            ->with('generated_secret', $secret);
    }

    public function edit(Shop $shop, PromptBuilder $prompts): View
    {
        return view('admin.hub.shops.edit', [
            'shop' => $shop,
            'styleGuide' => $shop->activePromptPack?->body ?? '',
            'knowledgeShops' => $this->knowledgeShops($shop),
            'styleGuideVersion' => $prompts->styleGuide($shop)['version'],
            'catalogExamples' => $shop->catalogExamples()->count(),
            'catalogImportError' => $this->catalogImportError($shop),
        ]);
    }

    public function update(SaveShopRequest $request, Shop $shop): RedirectResponse
    {
        $previousLevel = $shop->autonomy_level;
        $attributes = $this->attributes($request);
        $secret = null;

        if ($request->boolean('regenerate_secret')) {
            $attributes['secret'] = $secret = Str::random(64);
        }

        $shop->update($attributes);
        $this->saveStyleGuide($request, $shop);

        if ($previousLevel !== $shop->autonomy_level) {
            AuditLog::record('autonomy_level_changed', shop: $shop, user: $request->user(), details: [
                'from' => $previousLevel->value,
                'to' => $shop->autonomy_level->value,
            ]);
        }

        $redirect = redirect()->route('admin.hub.shops.edit', $shop)->with('status', 'Negozio aggiornato.');

        return $secret === null ? $redirect : $redirect->with('generated_secret', $secret);
    }

    public function sync(Shop $shop, DictionarySync $sync): RedirectResponse
    {
        try {
            $result = $sync->sync($shop);
        } catch (Throwable $exception) {
            return back()->withErrors(['shop' => $exception->getMessage()]);
        }

        return back()->with('status', "Dizionari aggiornati: {$result['categories']} categorie ({$result['new_categories']} nuove), {$result['features']} specifiche, {$result['new_brands']} marche nuove.");
    }

    public function check(Shop $shop, ConnectorFactory $connectors): RedirectResponse
    {
        try {
            $health = $connectors->for($shop)->health();
        } catch (Throwable $exception) {
            return back()->withErrors(['shop' => $exception->getMessage()]);
        }

        $version = $health['module_version'] ?? '?';
        $queue = $health['queue_length'] ?? '?';
        $writes = ($health['writes_enabled'] ?? false) ? 'scritture abilitate' : 'scritture bloccate sul negozio';

        return back()->with('status', "Il modulo risponde: versione {$version}, {$queue} eventi in coda, {$writes}.");
    }

    /**
     * The reason the last reading of the catalog failed, until a later one succeeds.
     */
    private function catalogImportError(Shop $shop): ?string
    {
        $last = AuditLog::query()
            ->where('shop_id', $shop->id)
            ->whereIn('action', ['catalog_imported', 'catalog_import_failed'])
            ->latest('id')
            ->first();

        return $last?->action === 'catalog_import_failed' ? ($last->details['error'] ?? 'errore sconosciuto') : null;
    }

    /**
     * Reading a whole catalog takes minutes, so it runs in the queue.
     */
    public function importCatalog(Request $request, Shop $shop): RedirectResponse
    {
        if (! $shop->is_active || ! $shop->hasSecret()) {
            return back()->withErrors(['shop' => 'Il negozio è spento o senza segreto: il catalogo non può essere letto.']);
        }

        ImportCatalog::dispatch($shop->id);
        AuditLog::record('catalog_import_requested', shop: $shop, user: $request->user());

        return back()->with('status', 'Lettura del catalogo avviata: gli esempi arrivano entro qualche minuto.');
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * The shops this one can take style guide, brand notes, category labels and examples from.
     *
     * @return Collection<int, Shop>
     */
    private function knowledgeShops(Shop $shop): Collection
    {
        return Shop::query()
            ->whereNull('knowledge_shop_id')
            ->when($shop->exists, fn ($query) => $query->whereKeyNot($shop->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function attributes(SaveShopRequest $request): array
    {
        return [
            ...$request->safe()->only(['name', 'slug', 'base_url', 'admin_url', 'logo_url', 'language_id', 'autonomy_level', 'spec_feature_name', 'daily_token_limit', 'knowledge_shop_id']),
            'is_active' => $request->boolean('is_active'),
            'is_paused' => $request->boolean('is_paused'),
            'rewrites_sheets' => $request->boolean('rewrites_sheets'),
        ];
    }

    /**
     * A changed guide becomes a new version; older versions are kept to go back to.
     */
    private function saveStyleGuide(Request $request, Shop $shop): void
    {
        $body = trim($request->string('style_guide')->toString());
        $current = $shop->activePromptPack;

        if ($body === trim((string) $current?->body)) {
            return;
        }

        $shop->promptPacks()->update(['is_active' => false]);

        if ($body === '') {
            AuditLog::record('style_guide_reset', shop: $shop, user: $request->user());

            return;
        }

        $pack = $shop->promptPacks()->create([
            'version' => ((int) $shop->promptPacks()->max('version')) + 1,
            'body' => $body,
            'is_active' => true,
            'created_by' => $request->user()?->id,
        ]);

        AuditLog::record('style_guide_changed', shop: $shop, user: $request->user(), details: ['version' => $pack->version]);
    }
}
