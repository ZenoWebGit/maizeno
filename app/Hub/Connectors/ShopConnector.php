<?php

namespace App\Hub\Connectors;

/**
 * The only way the hub talks to a shop. One implementation per platform.
 */
interface ShopConnector
{
    /**
     * Events queued by the shop after the given cursor.
     *
     * @return array{events: list<array<string, mixed>>, cursor: int}
     */
    public function events(int $afterId, int $limit): array;

    /**
     * Full picture of a product as it is on the shop now.
     *
     * @return array<string, mixed>
     */
    public function product(int $externalId): array;

    /**
     * One page of the sheets already on the shop, in order of identifier.
     *
     * @return array{products: list<array<string, mixed>>, cursor: int, more: bool}
     */
    public function catalog(int $afterId, int $limit): array;

    /**
     * @return array{categories: list<array<string, mixed>>, features: list<array<string, mixed>>, brands: list<array<string, mixed>>}
     */
    public function dictionaries(): array;

    /**
     * Writes texts, secondary categories and feature values. Safe to repeat with the same key.
     *
     * @param  array<string, string>  $texts
     * @param  list<int>  $categoryIds
     * @param  list<array{id_feature: int, id_feature_value: int}>  $featureValues
     * @return array<string, mixed>
     */
    public function apply(int $externalId, string $key, array $texts, array $categoryIds = [], array $featureValues = []): array;

    /**
     * Puts back the values saved before the first write.
     *
     * @return array<string, mixed>
     */
    public function restore(int $externalId): array;

    /**
     * @return array<string, mixed>
     */
    public function setState(int $externalId, ?bool $active, string $reviewState): array;

    /**
     * @return array<string, mixed>
     */
    public function health(): array;
}
