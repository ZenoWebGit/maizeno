<?php

namespace App\View\Composers;

use App\Enums\ProductStatus;
use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HubLayoutComposer
{
    public function __construct(private Request $request) {}

    /**
     * Give the panel layouts the shop whose name and logo they show, and the review backlog.
     */
    public function compose(View $view): void
    {
        $shop = $this->shop();

        $view->with('hubShop', $shop);
        $view->with('hubReviewCount', $this->request->user()?->is_admin ? $this->awaitingReview($shop) : 0);
    }

    /**
     * How many product sheets wait for a person, shown next to the menu entry.
     */
    private function awaitingReview(?Shop $shop): int
    {
        return TrackedProduct::query()
            ->whereIn('status', ProductStatus::awaitingReview())
            ->when($shop, fn ($query) => $query->whereBelongsTo($shop))
            ->count();
    }

    private function shop(): ?Shop
    {
        return $this->request->user()?->is_admin
            ? $this->shopOfThePage() ?? $this->onlyShop()
            : $this->onlyShop();
    }

    /**
     * The shop the address points at. Read only for administrators, so a visitor
     * cannot walk through the connected shops by changing the address.
     */
    private function shopOfThePage(): ?Shop
    {
        $shop = $this->request->route('shop');

        if ($shop instanceof Shop) {
            return $shop;
        }

        $product = $this->request->route('product');

        if ($product instanceof TrackedProduct) {
            return $product->shop;
        }

        if ($this->request->filled('shop')) {
            return Shop::query()->find($this->request->integer('shop'));
        }

        return null;
    }

    /**
     * With a single connected shop every page of the panel is about that shop.
     */
    private function onlyShop(): ?Shop
    {
        $shops = Shop::query()->where('is_active', true)->limit(2)->get();

        return $shops->count() === 1 ? $shops->first() : null;
    }
}
