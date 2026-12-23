<?php

namespace App\Http\Controllers\Admin\Hub;

use App\Enums\CategoryLabel;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('filter', 'review')->toString();
        $shopId = $request->integer('shop') ?: null;
        $brand = $request->string('brand')->toString() ?: null;

        $base = TrackedProduct::query()
            ->when($shopId, fn ($query) => $query->where('shop_id', $shopId))
            ->when($brand, fn ($query) => $query->where('brand', $brand));

        $products = (clone $base)
            ->with(['shop', 'latestProposal'])
            ->when($filter === 'review', fn ($query) => $query->whereIn('status', ProductStatus::awaitingReview()))
            ->when($filter === 'today', fn ($query) => $query->where('detected_at', '>=', now()->startOfDay()))
            ->when($filter === 'low_score', fn ($query) => $query->whereIn('status', ProductStatus::awaitingReview())->where('score', '<', config('hub.autonomy.auto_activation_score')))
            ->when($filter === 'garment', fn ($query) => $query->whereIn('status', ProductStatus::awaitingReview())->where('needs_garment_check', true))
            ->when($filter === 'working', fn ($query) => $query->whereIn('status', [ProductStatus::Detected, ProductStatus::Queued, ProductStatus::Processing]))
            ->when($filter === 'errors', fn ($query) => $query->where('status', ProductStatus::Error))
            ->when($filter === 'approved', fn ($query) => $query->where('status', ProductStatus::Approved))
            ->when($filter === 'all', fn ($query) => $query->whereNotIn('status', [ProductStatus::Historical]))
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $today = now()->startOfDay();

        return view('admin.hub.products.index', [
            'products' => $products,
            'filter' => $filter,
            'shopId' => $shopId,
            'brand' => $brand,
            'shops' => Shop::query()->orderBy('name')->get(['id', 'name']),
            'brands' => (clone $base)->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
            'counters' => [
                'detected' => (clone $base)->where('detected_at', '>=', $today)->count(),
                'processed' => (clone $base)->where('processed_at', '>=', $today)->count(),
                'review' => (clone $base)->whereIn('status', ProductStatus::awaitingReview())->count(),
                'approved' => (clone $base)->where('approved_at', '>=', $today)->count(),
            ],
        ]);
    }

    public function show(TrackedProduct $product): View
    {
        $product->load(['shop', 'latestProposal.reviews.user', 'approver']);

        return view('admin.hub.products.show', [
            'product' => $product,
            'proposal' => $product->latestProposal,
            'categories' => $product->shop->categories()
                ->where('label', CategoryLabel::Stable)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['external_id', 'name']),
            'lastRun' => $product->runs()->with('steps')->latest('id')->first(),
        ]);
    }
}
