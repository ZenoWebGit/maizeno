<?php

namespace App\Hub\Pipeline;

use App\Enums\ProductStatus;
use App\Models\CatalogExample;
use App\Models\Proposal;
use App\Models\TrackedProduct;
use Closure;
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
     * The sheets of the brand, the ones of the same type first. When the brand has too few,
     * sheets of the same type from other brands fill the list, and a few more are added when
     * too few carry a description worth following.
     *
     * The list does not depend on the single product, only on its brand and type: the products
     * of a load share it, so the request can reuse it from the cache.
     *
     * @return list<array<string, mixed>>
     */
    public function for(TrackedProduct $product): array
    {
        $limit = (int) config('hub.examples_per_request');
        $type = data_get($product->snapshot, 'default_category.name');

        $approved = $this->approved($product, $type, $limit);
        $sheets = collect();

        if (filled($product->brand)) {
            $sheets = $this->sheets($product, $type, $sheets, $limit - $approved->count(),
                fn (Builder $query) => $query->where('brand', $product->brand));
        }

        if (filled($type)) {
            $sheets = $sheets->concat($this->sheets($product, $type, $sheets, $limit - $approved->count() - $sheets->count(),
                fn (Builder $query) => $query->where('type', $type)));
        }

        $described = $approved->filter(fn (array $example): bool => filled($example['descrizione'] ?? null))->count()
            + $sheets->where('has_full_description', true)->count();

        $sheets = $sheets->concat($this->sheets($product, $type, $sheets, (int) config('hub.examples.min_with_description') - $described,
            fn (Builder $query) => $query->where('has_full_description', true)));

        return $approved->concat($sheets->map($this->example(...)))->values()->all();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function approved(TrackedProduct $product, ?string $type, int $limit): Collection
    {
        return Proposal::query()
            ->with('product')
            ->whereHas('product', fn ($query) => $query
                ->whereIn('shop_id', array_unique([$product->shop_id, $product->shop->knowledge()->id]))
                ->where('brand', $product->brand)
                ->where('status', ProductStatus::Approved)
                ->whereKeyNot($product->id))
            ->latest('id')
            ->limit($limit * 2)
            ->get()
            ->unique('tracked_product_id')
            ->sortByDesc(fn (Proposal $proposal): int => data_get($proposal->product->snapshot, 'default_category.name') === $type ? 1 : 0)
            ->take($limit)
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
     * Sheets of the shop not picked yet: same type first, then the ones with a full description, then the most recent.
     *
     * @param  Collection<int, CatalogExample>  $picked
     * @param  Closure(Builder<CatalogExample>): mixed  $scope
     * @return Collection<int, CatalogExample>
     */
    private function sheets(TrackedProduct $product, ?string $type, Collection $picked, int $limit, Closure $scope): Collection
    {
        if ($limit <= 0) {
            return collect();
        }

        // The sheets are the ones of the knowledge shop: a test copy shows the sheets of the real shop.
        $shopId = $product->shop->knowledge()->id;

        return CatalogExample::query()
            ->where('shop_id', $shopId)
            ->where('external_id', '!=', $product->external_id)
            // Sheets approved in the hub already come in as proposals.
            ->whereNotIn('external_id', TrackedProduct::query()
                ->select('external_id')
                ->where('shop_id', $shopId)
                ->where('status', ProductStatus::Approved))
            ->whereNotIn('id', $picked->pluck('id'))
            ->tap($scope)
            ->when(filled($type), fn (Builder $query) => $query->orderByRaw('case when type = ? then 0 else 1 end', [$type]))
            ->orderByDesc('has_full_description')
            ->orderByDesc('created_on_shop_at')
            ->orderByDesc('external_id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function example(CatalogExample $example): array
    {
        return array_filter([
            'marca' => $example->brand,
            'tipo' => $example->type,
            'nome' => $example->name,
            'riepilogo' => $example->summary_lines,
            // Short descriptions belong to the old generation of texts: they are not a model to follow.
            'descrizione' => $example->has_full_description ? $this->description($example) : null,
        ], fn (mixed $value): bool => $value !== null);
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
