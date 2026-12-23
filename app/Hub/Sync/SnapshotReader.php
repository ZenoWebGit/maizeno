<?php

namespace App\Hub\Sync;

use App\Hub\Connectors\ConnectorFactory;
use App\Models\TrackedProduct;

/**
 * Reads a product from its shop and keeps the data as the source wrote them.
 */
class SnapshotReader
{
    public function __construct(private readonly ConnectorFactory $connectors) {}

    public function refresh(TrackedProduct $product): void
    {
        $snapshot = $this->connectors->for($product->shop)->product($product->external_id);

        $product->update([
            'snapshot' => $snapshot,
            'snapshot_hash' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
            'reference' => $snapshot['reference'] ?? $product->reference,
            'brand' => data_get($snapshot, 'brand.name', $product->brand),
            'is_active_on_shop' => isset($snapshot['active']) ? (bool) $snapshot['active'] : $product->is_active_on_shop,
        ]);
    }
}
