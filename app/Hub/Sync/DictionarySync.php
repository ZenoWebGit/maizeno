<?php

namespace App\Hub\Sync;

use App\Enums\CategoryLabel;
use App\Hub\Connectors\ConnectorFactory;
use App\Models\AuditLog;
use App\Models\Shop;

/**
 * Copies categories, features and brands of a shop into the hub.
 * Labels given by people are never overwritten; new categories are born "to classify".
 */
class DictionarySync
{
    public function __construct(private readonly ConnectorFactory $connectors) {}

    /**
     * @return array{categories: int, new_categories: int, features: int, new_brands: int}
     */
    public function sync(Shop $shop): array
    {
        $dictionaries = $this->connectors->for($shop)->dictionaries();

        $existing = $shop->categories()->get()->keyBy('external_id');
        $seen = [];
        $created = 0;

        foreach ($dictionaries['categories'] as $category) {
            $externalId = (int) ($category['id'] ?? 0);

            if ($externalId <= 0 || blank($category['name'] ?? null)) {
                continue;
            }

            $seen[] = $externalId;
            $attributes = [
                'parent_external_id' => isset($category['id_parent']) ? (int) $category['id_parent'] : null,
                'name' => (string) $category['name'],
                'path' => $category['path'] ?? null,
                'is_active' => (bool) ($category['active'] ?? true),
            ];

            if ($existing->has($externalId)) {
                $existing->get($externalId)->update($attributes);

                continue;
            }

            $shop->categories()->create([...$attributes, 'external_id' => $externalId, 'label' => CategoryLabel::Unclassified]);
            $created++;
        }

        $shop->categories()->whereNotIn('external_id', $seen)->update(['is_active' => false]);

        $knownBrands = $shop->brandSheets()->pluck('name')->map(fn (string $name): string => mb_strtolower($name))->all();
        $newBrands = 0;

        foreach ($dictionaries['brands'] as $brand) {
            $name = trim((string) ($brand['name'] ?? ''));

            if ($name === '' || in_array(mb_strtolower($name), $knownBrands, true)) {
                continue;
            }

            $shop->brandSheets()->create(['name' => $name]);
            $knownBrands[] = mb_strtolower($name);
            $newBrands++;
        }

        $shop->update([
            'feature_dictionary' => $dictionaries['features'],
            'dictionaries_synced_at' => now(),
        ]);

        $result = [
            'categories' => count($seen),
            'new_categories' => $created,
            'features' => count($dictionaries['features']),
            'new_brands' => $newBrands,
        ];

        AuditLog::record('dictionaries_synced', shop: $shop, details: $result);

        return $result;
    }
}
