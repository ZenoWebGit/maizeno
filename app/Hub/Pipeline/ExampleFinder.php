<?php

namespace App\Hub\Pipeline;

use App\Enums\ProductStatus;
use App\Models\CatalogExample;
use App\Models\Proposal;
use App\Models\TrackedProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Picks the sheets shown to the writer as models of tone and structure: first the ones
 * approved in the hub, then the ones already written on the shop.
 */
class ExampleFinder
{
    public function __construct(private readonly HtmlText $html) {}

    /**
     * Closest sheets first: same brand and type, then same type, then same brand.
     *
     * @return list<array<string, mixed>>
     */
    public function for(TrackedProduct $product): array
    {
        $limit = (int) config('hub.examples_per_request');
        $type = data_get($product->snapshot, 'default_category.name');

        $examples = $this->approved($product, $type)->take($limit);

        if ($examples->count() < $limit) {
            $examples = $examples->concat($this->fromCatalog($product, $type, $limit - $examples->count()));
        }

        return $examples->values()->all();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function approved(TrackedProduct $product, ?string $type): Collection
    {
        return Proposal::query()
            ->with('product')
            ->whereHas('product', fn ($query) => $query
                ->where('shop_id', $product->shop_id)
                ->where('brand', $product->brand)
                ->where('status', ProductStatus::Approved)
                ->whereKeyNot($product->id))
            ->latest('id')
            ->limit(30)
            ->get()
            ->unique('tracked_product_id')
            ->sortByDesc(fn (Proposal $proposal): int => data_get($proposal->product->snapshot, 'default_category.name') === $type ? 1 : 0)
            ->map(fn (Proposal $proposal): array => [
                'marca' => $proposal->product->brand,
                'tipo' => data_get($proposal->product->snapshot, 'default_category.name'),
                'nome' => $proposal->fields['name'] ?? null,
                'riepilogo' => $proposal->fields['summary_lines'] ?? [],
                'descrizione' => $proposal->fields['description'] ?? null,
            ])
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function fromCatalog(TrackedProduct $product, ?string $type, int $limit): Collection
    {
        $tiers = [];

        if (filled($product->brand) && filled($type)) {
            $tiers[] = fn (Builder $query) => $query->where('brand', $product->brand)->where('type', $type);
        }

        if (filled($type)) {
            $tiers[] = fn (Builder $query) => $query->where('type', $type);
        }

        if (filled($product->brand)) {
            $tiers[] = fn (Builder $query) => $query->where('brand', $product->brand);
        }

        $picked = collect();

        foreach ($tiers as $tier) {
            if ($picked->count() >= $limit) {
                break;
            }

            $pool = CatalogExample::query()
                ->where('shop_id', $product->shop_id)
                ->where('external_id', '!=', $product->external_id)
                // Sheets approved in the hub already come in as proposals.
                ->whereNotIn('external_id', TrackedProduct::query()
                    ->select('external_id')
                    ->where('shop_id', $product->shop_id)
                    ->where('status', ProductStatus::Approved))
                ->whereNotIn('id', $picked->pluck('id'))
                ->tap($tier)
                ->orderByDesc('has_full_description')
                ->orderByDesc('created_on_shop_at')
                ->orderByDesc('external_id')
                ->limit(config('hub.examples.pool_size'))
                ->get();

            // Every product draws its own examples from the pool, and draws the same ones when it is retried.
            $picked = $picked->concat(
                $pool
                    ->sortBy(fn (CatalogExample $example): string => ($example->has_full_description ? '0' : '1').hash('xxh3', "{$product->id}:{$example->id}"))
                    ->take($limit - $picked->count())
            );
        }

        return $picked->map(fn (CatalogExample $example): array => array_filter([
            'marca' => $example->brand,
            'tipo' => $example->type,
            'nome' => $example->name,
            'riepilogo' => $example->summary_lines,
            // Short descriptions belong to the old generation of texts: they are not a model to follow.
            'descrizione' => $example->has_full_description ? $this->description($example) : null,
        ], fn (mixed $value): bool => $value !== null))->values();
    }

    /**
     * The description with its bold, as the writer is asked to mark it.
     */
    private function description(CatalogExample $example): ?string
    {
        return filled($example->description_html)
            ? $this->html->paragraphs((string) $example->description_html, keepBold: true)
            : $example->description;
    }
}
