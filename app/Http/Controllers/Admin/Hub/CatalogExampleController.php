<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Http\Controllers\Controller;
use App\Models\CatalogExample;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogExampleController extends Controller
{
    /**
     * Most examples one request can return.
     */
    private const PAGE_MAX = 1000;

    /**
     * The sheets read from the shop, page after page, with the texts as they are written there.
     * It serves the study of the writing rules in use: by brand, by type, by year.
     */
    public function index(Request $request, Shop $shop): JsonResponse
    {
        $after = max(0, $request->integer('after'));
        $limit = min(self::PAGE_MAX, max(1, $request->integer('limit', self::PAGE_MAX)));

        $examples = $shop->catalogExamples()
            ->where('external_id', '>', $after)
            ->orderBy('external_id')
            ->limit($limit + 1)
            ->get();

        $more = $examples->count() > $limit;
        $page = $examples->take($limit);

        return response()->json([
            'examples' => $page->map(fn (CatalogExample $example): array => [
                'id' => $example->external_id,
                'reference' => $example->reference,
                'brand' => $example->brand,
                'type' => $example->type,
                'name' => $example->name,
                'summary_lines' => $example->summary_lines,
                'summary_html' => $example->summary_html,
                'description' => $example->description,
                'description_html' => $example->description_html,
                'meta_description' => $example->meta_description,
                'active' => $example->is_active_on_shop,
                'created' => $example->created_on_shop_at?->toDateString(),
            ])->values(),
            'cursor' => $page->last()?->external_id ?? $after,
            'more' => $more,
        ]);
    }
}
