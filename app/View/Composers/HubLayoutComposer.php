<?php

namespace App\View\Composers;

use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HubLayoutComposer
{
    public function __construct(private Request $request) {}

    /**
     * Give the panel layouts the shop whose name and logo go in the page header.
     */
    public function compose(View $view): void
    {
        $view->with('hubShop', $this->shop());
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
