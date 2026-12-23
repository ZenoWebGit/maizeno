<?php

namespace App\Hub\Pipeline;

use App\Enums\CategoryLabel;
use App\Enums\ProductStatus;
use App\Models\CatalogExample;
use App\Models\Proposal;
use App\Models\ShopCategory;
use App\Models\TrackedProduct;
use Illuminate\Support\Str;

/**
 * Checks done by code, not by the model. Every issue carries a severity:
 * "blocking" issues keep a product from being activated without a person.
 */
class ProposalChecker
{
    /**
     * @param  array<string, mixed>  $fields
     * @param  list<array<string, mixed>>  $facts
     * @return list<array{code: string, severity: string, message: string}>
     */
    public function check(TrackedProduct $product, array $fields, array $facts): array
    {
        return [
            ...$this->checkName($product, $fields),
            ...$this->checkSummary($fields, $facts),
            ...$this->checkDescription($product, $fields),
            ...$this->checkMetaDescription($fields),
            ...$this->checkCategories($product, $fields),
            ...$this->checkForbiddenPhrases($fields),
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkName(TrackedProduct $product, array $fields): array
    {
        $issues = [];
        $name = trim((string) ($fields['name'] ?? ''));
        $reference = trim((string) $product->reference);

        if ($name === '') {
            return [$this->issue('name_missing', 'blocking', 'Il nome è vuoto.')];
        }

        if ($reference !== '' && ! Str::endsWith($name, $reference)) {
            $issues[] = $this->issue('name_code_not_last', 'blocking', "Il codice {$reference} non è in fondo al nome.");
        }

        if (filled($product->brand) && Str::contains(Str::lower($name), Str::lower($product->brand))) {
            $issues[] = $this->issue('name_contains_brand', 'warning', 'Il nome contiene la marca: la aggiunge già il sito.');
        }

        $withoutCode = $reference === '' ? $name : trim(Str::beforeLast($name, $reference));

        if ($withoutCode !== '' && Str::upper($withoutCode) === $withoutCode && preg_match('/\p{L}{4,}/u', $withoutCode)) {
            $issues[] = $this->issue('name_uppercase', 'blocking', 'Il nome è scritto tutto in maiuscolo.');
        }

        if (Str::length($name) > config('hub.rules.name_max_length')) {
            $issues[] = $this->issue('name_too_long', 'blocking', 'Il nome supera la lunghezza ammessa dal negozio.');
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<array<string, mixed>>  $facts
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkSummary(array $fields, array $facts): array
    {
        $issues = [];
        $lines = array_values(array_filter(array_map(fn (mixed $line): string => trim((string) $line), $fields['summary_lines'] ?? [])));
        $count = count($lines);
        $prefix = config('hub.rules.composition_prefix');

        if ($count < config('hub.rules.summary_min_lines') || $count > config('hub.rules.summary_max_lines')) {
            $issues[] = $this->issue('summary_line_count', 'warning', "Il riepilogo ha {$count} righe: ne servono da ".config('hub.rules.summary_min_lines').' a '.config('hub.rules.summary_max_lines').'.');
        }

        if (collect($lines)->contains(fn (string $line): bool => Str::endsWith($line, '.'))) {
            $issues[] = $this->issue('summary_trailing_period', 'warning', 'Una riga del riepilogo finisce con il punto.');
        }

        $hasCompositionFact = $this->hasSourcedFact($facts, 'composition');
        $compositionLines = collect($lines)->filter(fn (string $line): bool => Str::startsWith(Str::lower($line), Str::lower($prefix)));

        if ($compositionLines->isNotEmpty() && ! $hasCompositionFact) {
            $issues[] = $this->issue('composition_without_source', 'blocking', 'Il riepilogo riporta una composizione che non ha una fonte.');
        }

        if ($compositionLines->isNotEmpty() && $compositionLines->keys()->first() !== 0) {
            $issues[] = $this->issue('composition_not_first', 'warning', 'La composizione non è la prima riga del riepilogo.');
        }

        if ($compositionLines->isEmpty()) {
            $issues[] = $this->issue('composition_missing', 'warning', 'Composizione non verificata: da controllare con il capo in mano.');
        }

        $mentionsWeight = collect($lines)->contains(
            fn (string $line): bool => Str::contains(Str::lower($line), array_map(Str::lower(...), config('hub.rules.weight_phrases')))
        );

        if ($mentionsWeight && ! $this->hasSourcedFact($facts, 'weight')) {
            $issues[] = $this->issue('weight_without_source', 'blocking', 'Il riepilogo indica la pesantezza senza una fonte.');
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkDescription(TrackedProduct $product, array $fields): array
    {
        $issues = [];
        $description = trim((string) ($fields['description'] ?? ''));
        $length = Str::length($description);

        if ($length < config('hub.rules.description_min_length') || $length > config('hub.rules.description_max_length')) {
            $issues[] = $this->issue('description_length', 'warning', "La descrizione è di {$length} caratteri: l'intervallo è ".config('hub.rules.description_min_length').'-'.config('hub.rules.description_max_length').'.');
        }

        if ($description === '') {
            return $issues;
        }

        $opening = $this->opening($description);

        foreach ($this->recentDescriptions($product) as $other) {
            if ($this->opening($other) === $opening) {
                $issues[] = $this->issue('description_same_opening', 'warning', "La descrizione inizia come un'altra scheda recente della stessa marca.");

                break;
            }
        }

        foreach ($this->recentDescriptions($product) as $other) {
            similar_text(Str::lower($description), Str::lower($other), $percent);

            if ($percent >= config('hub.rules.similarity_threshold')) {
                $issues[] = $this->issue('description_too_similar', 'blocking', "La descrizione è troppo simile a un'altra scheda del catalogo.");

                break;
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkMetaDescription(array $fields): array
    {
        $length = Str::length(trim((string) ($fields['meta_description'] ?? '')));

        if ($length < config('hub.rules.meta_description_min_length') || $length > config('hub.rules.meta_description_max_length')) {
            return [$this->issue('meta_description_length', 'warning', "La meta descrizione è di {$length} caratteri: l'intervallo è ".config('hub.rules.meta_description_min_length').'-'.config('hub.rules.meta_description_max_length').'.')];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkCategories(TrackedProduct $product, array $fields): array
    {
        $issues = [];
        $ids = array_map(intval(...), $fields['secondary_category_ids'] ?? []);

        $known = ShopCategory::query()
            ->where('shop_id', $product->shop_id)
            ->whereIn('external_id', $ids)
            ->get()
            ->keyBy('external_id');

        foreach ($ids as $id) {
            $category = $known->get($id);

            if ($category === null || ! $category->is_active || ! $category->label->assignable()) {
                $issues[] = $this->issue('category_not_assignable', 'blocking', "La categoria {$id} non è tra le secondarie stabili del negozio.");
            }
        }

        if ($ids === []) {
            $issues[] = $this->issue('no_secondary_category', 'warning', 'Nessuna categoria secondaria stabile assegnata.');
        }

        $defaultId = data_get($product->snapshot, 'default_category.id');

        if ($defaultId !== null) {
            $default = ShopCategory::query()
                ->where('shop_id', $product->shop_id)
                ->where('external_id', (int) $defaultId)
                ->first();

            if ($default !== null && in_array($default->label, [CategoryLabel::Promotional, CategoryLabel::Service], true)) {
                $issues[] = $this->issue('default_category_not_stable', 'blocking', "La categoria principale \"{$default->name}\" è promozionale o di servizio: va corretta all'origine.");
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<array{code: string, severity: string, message: string}>
     */
    private function checkForbiddenPhrases(array $fields): array
    {
        $text = Str::lower(implode("\n", [
            (string) ($fields['name'] ?? ''),
            implode("\n", array_map(strval(...), $fields['summary_lines'] ?? [])),
            (string) ($fields['description'] ?? ''),
            (string) ($fields['meta_description'] ?? ''),
        ]));

        $issues = [];

        foreach (config('hub.rules.forbidden_phrases') as $phrase) {
            if (Str::contains($text, Str::lower($phrase))) {
                $issues[] = $this->issue('forbidden_phrase', 'blocking', "Il testo contiene un'espressione non ammessa: \"{$phrase}\".");
            }
        }

        return $issues;
    }

    /**
     * @param  list<array<string, mixed>>  $facts
     */
    private function hasSourcedFact(array $facts, string $key): bool
    {
        return collect($facts)->contains(
            fn (array $fact): bool => ($fact['key'] ?? null) === $key && filled($fact['source_url'] ?? null) && filled($fact['value'] ?? null)
        );
    }

    /**
     * @return list<string>
     */
    private function recentDescriptions(TrackedProduct $product): array
    {
        $limit = config('hub.rules.recent_descriptions');

        $approved = Proposal::query()
            ->whereHas('product', fn ($query) => $query
                ->where('shop_id', $product->shop_id)
                ->where('brand', $product->brand)
                ->where('status', ProductStatus::Approved)
                ->whereKeyNot($product->id))
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Proposal $proposal): string => (string) ($proposal->fields['description'] ?? ''));

        // The sheets written by hand on the shop count too: a new text must not repeat them.
        $onShop = CatalogExample::query()
            ->where('shop_id', $product->shop_id)
            ->where('brand', $product->brand)
            ->where('external_id', '!=', $product->external_id)
            ->whereNotNull('description')
            ->orderByDesc('created_on_shop_at')
            ->orderByDesc('external_id')
            ->limit($limit)
            ->pluck('description');

        return $approved->concat($onShop)->filter()->values()->all();
    }

    private function opening(string $text): string
    {
        return Str::lower(Str::substr(trim($text), 0, config('hub.rules.opening_compare_length')));
    }

    /**
     * @return array{code: string, severity: string, message: string}
     */
    private function issue(string $code, string $severity, string $message): array
    {
        return ['code' => $code, 'severity' => $severity, 'message' => $message];
    }
}
