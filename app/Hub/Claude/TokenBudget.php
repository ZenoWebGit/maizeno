<?php

namespace App\Hub\Claude;

use App\Models\RunStep;
use App\Models\Shop;

class TokenBudget
{
    public function limitFor(Shop $shop): ?int
    {
        $limit = $shop->daily_token_limit ?? config('hub.claude.daily_token_limit');

        return blank($limit) ? null : (int) $limit;
    }

    public function usedToday(Shop $shop): int
    {
        return (int) RunStep::query()
            ->whereHas('run.product', fn ($query) => $query->where('shop_id', $shop->id))
            ->where('created_at', '>=', now()->startOfDay())
            ->selectRaw('coalesce(sum(input_tokens + output_tokens), 0) as total')
            ->value('total');
    }

    /**
     * @throws BudgetExceededException
     */
    public function ensureAvailable(Shop $shop): void
    {
        $limit = $this->limitFor($shop);

        if ($limit !== null && $this->usedToday($shop) >= $limit) {
            throw new BudgetExceededException("Tetto giornaliero di consumo raggiunto per {$shop->name}: le elaborazioni riprendono domani.");
        }
    }
}
