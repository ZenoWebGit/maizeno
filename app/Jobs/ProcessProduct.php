<?php

namespace App\Jobs;

use App\Enums\ProductStatus;
use App\Hub\Claude\BudgetExceededException;
use App\Hub\Pipeline\ProductPipeline;
use App\Models\AuditLog;
use App\Models\TrackedProduct;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class ProcessProduct implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 900;

    public int $uniqueFor = 900;

    public function __construct(
        public int $productId,
        public ?string $note = null,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->productId;
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [120];
    }

    public function handle(ProductPipeline $pipeline): void
    {
        $product = TrackedProduct::query()->with('shop')->find($this->productId);

        if ($product === null || ! in_array($product->status, [ProductStatus::Queued, ProductStatus::Error, ProductStatus::Processing], true)) {
            return;
        }

        if (! $product->shop->canBePolled() || ! $product->shop->rewrites_sheets) {
            // Paused, switched off or only read: leave it for the next poll.
            $product->update(['status' => ProductStatus::Detected]);

            return;
        }

        try {
            $pipeline->run($product, $this->note);
        } catch (BudgetExceededException $exception) {
            $product->update(['status' => ProductStatus::Detected, 'last_event_at' => now()]);
            $product->shop->update(['last_error' => $exception->getMessage()]);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $product = TrackedProduct::query()->find($this->productId);

        if ($product === null) {
            return;
        }

        $product->update(['status' => ProductStatus::Error]);
        AuditLog::record('processing_failed', product: $product, details: ['error' => Str::limit((string) $exception?->getMessage(), 500)]);
    }
}
