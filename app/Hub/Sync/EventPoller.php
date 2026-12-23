<?php

namespace App\Hub\Sync;

use App\Enums\ProductStatus;
use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Connectors\ShopConnector;
use App\Jobs\ProcessProduct;
use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\TrackedProduct;

/**
 * Reads the queue of a shop module and turns its events into tracked products.
 * The shop never calls the hub: it is always the hub that asks.
 */
class EventPoller
{
    public function __construct(private readonly ConnectorFactory $connectors) {}

    /**
     * @return int Number of events handled.
     */
    public function poll(Shop $shop): int
    {
        $connector = $this->connectors->for($shop);
        $result = $connector->events($shop->event_cursor, config('hub.shop.events_per_poll'));

        foreach ($result['events'] as $event) {
            $this->handle($shop, $connector, $event);
        }

        $shop->update([
            'event_cursor' => max($shop->event_cursor, $result['cursor']),
            'last_polled_at' => now(),
            'last_error' => null,
        ]);

        return count($result['events']);
    }

    /**
     * Queues the new products that have been quiet long enough for the source to have finished writing.
     *
     * @return int Number of products queued.
     */
    public function dispatchSettled(Shop $shop): int
    {
        $products = $shop->products()
            ->where('status', ProductStatus::Detected)
            ->where('last_event_at', '<=', now()->subSeconds(config('hub.shop.settle_seconds')))
            ->get();

        foreach ($products as $product) {
            $product->update(['status' => ProductStatus::Queued]);
            ProcessProduct::dispatch($product->id);
        }

        return $products->count();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handle(Shop $shop, ShopConnector $connector, array $event): void
    {
        $externalId = (int) ($event['id_product'] ?? 0);

        if ($externalId <= 0) {
            return;
        }

        $product = $shop->products()->where('external_id', $externalId)->first();

        match ($event['type'] ?? null) {
            'product_add', 'reconciled' => $this->detected($shop, $connector, $product, $externalId, $event),
            'product_update', 'image_add' => $product === null ? null : $this->updated($product, $event),
            'product_delete' => $product === null ? null : $this->deleted($product),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function detected(Shop $shop, ShopConnector $connector, ?TrackedProduct $product, int $externalId, array $event): void
    {
        if ($product !== null) {
            return;
        }

        $product = $shop->products()->create([
            'external_id' => $externalId,
            'reference' => $event['reference'] ?? null,
            'status' => ProductStatus::Detected,
            'is_active_on_shop' => isset($event['active']) ? (bool) $event['active'] : null,
            'detected_at' => now(),
            'last_event_at' => now(),
        ]);

        AuditLog::record('detected', product: $product, details: ['event' => $event['type'] ?? null]);

        if (! $shop->autonomy_level->writesToShop()) {
            // Simulation: observe only, the product stays as the source created it.
            return;
        }

        // A raw sheet must not stay online: it comes back only when a person approves it.
        $connector->setState($externalId, false, 'in_attesa');
        $product->update(['is_active_on_shop' => false]);

        AuditLog::record('deactivated_on_detection', product: $product);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function updated(TrackedProduct $product, array $event): void
    {
        $active = isset($event['active']) ? (bool) $event['active'] : null;

        if ($product->status === ProductStatus::Detected) {
            // The source is still writing: restart the quiet period.
            $product->update(['last_event_at' => now(), 'is_active_on_shop' => $active ?? $product->is_active_on_shop]);

            return;
        }

        if ($product->status === ProductStatus::InReview && $active === true && $product->is_active_on_shop === false) {
            $product->update(['is_active_on_shop' => true]);
            AuditLog::record('reactivated_externally', product: $product);
        }

        $hash = $event['fields_hash'] ?? null;

        if ($product->status === ProductStatus::Approved
            && filled($hash)
            && filled($product->approved_fields_hash)
            && $hash !== $product->approved_fields_hash) {
            // Record it once per overwrite, then follow the new values.
            $product->update(['approved_fields_hash' => $hash]);
            AuditLog::record('approved_fields_overwritten', product: $product);
        }
    }

    private function deleted(TrackedProduct $product): void
    {
        $product->update(['status' => ProductStatus::Excluded]);

        AuditLog::record('deleted_on_shop', product: $product);
    }
}
