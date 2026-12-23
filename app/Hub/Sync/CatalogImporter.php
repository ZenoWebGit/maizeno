<?php

namespace App\Hub\Sync;

use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Pipeline\HtmlText;
use App\Models\AuditLog;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies into the hub the sheets already written on a shop, to use them as examples.
 * Raw sheets, still as the supplier wrote them, and sheets waiting for a review stay out.
 */
class CatalogImporter
{
    /**
     * States in which the texts on the shop have not been approved by a person yet.
     */
    private const UNREVIEWED_STATES = ['in_attesa', 'proposta_applicata'];

    public function __construct(
        private readonly ConnectorFactory $connectors,
        private readonly HtmlText $html,
    ) {}

    /**
     * @return array{read: int, kept: int, removed: int}
     */
    public function import(Shop $shop): array
    {
        $connector = $this->connectors->for($shop);
        $after = 0;
        $read = 0;
        $kept = [];
        $sheetsPerCategory = [];

        do {
            $page = $connector->catalog($after, config('hub.examples.page_size'));

            DB::transaction(function () use ($shop, $page, &$read, &$kept, &$sheetsPerCategory): void {
                foreach ($page['products'] as $row) {
                    $read++;
                    $example = $this->example($row);

                    if ($example === null) {
                        continue;
                    }

                    $shop->catalogExamples()->updateOrCreate(['external_id' => $example['external_id']], $example);
                    $kept[] = $example['external_id'];

                    foreach ($example['category_external_ids'] as $categoryId) {
                        $sheetsPerCategory[$categoryId] = ($sheetsPerCategory[$categoryId] ?? 0) + 1;
                    }
                }
            });

            $advanced = $page['cursor'] > $after;
            $after = $page['cursor'];
        } while ($page['more'] && $advanced);

        $removed = $this->removeMissing($shop, $kept);
        $this->saveCategoryCounts($shop, $sheetsPerCategory);

        $shop->update(['catalog_imported_at' => now()]);

        $result = ['read' => $read, 'kept' => count($kept), 'removed' => $removed];

        AuditLog::record('catalog_imported', shop: $shop, details: $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function example(array $row): ?array
    {
        $externalId = (int) ($row['id_product'] ?? 0);
        $reference = trim((string) ($row['reference'] ?? ''));
        $name = trim((string) data_get($row, 'texts.name'));
        $summaryLines = $this->html->lines((string) data_get($row, 'texts.description_short'));

        if ($externalId <= 0
            || in_array($row['review_state'] ?? '', self::UNREVIEWED_STATES, true)
            || ! $this->isWrittenSheet($name, $reference, $summaryLines)) {
            return null;
        }

        $description = $this->html->paragraphs((string) data_get($row, 'texts.description'));

        return [
            'external_id' => $externalId,
            'reference' => $reference === '' ? null : $reference,
            'brand' => filled($row['brand'] ?? null) ? trim((string) $row['brand']) : null,
            'type' => filled(data_get($row, 'default_category.name')) ? trim((string) data_get($row, 'default_category.name')) : null,
            'name' => Str::limit($name, 480, ''),
            'summary_lines' => $summaryLines,
            'summary_html' => $this->original(data_get($row, 'texts.description_short')),
            'description' => $description === '' ? null : $description,
            'description_html' => $this->original(data_get($row, 'texts.description')),
            'meta_description' => $this->original(data_get($row, 'texts.meta_description')),
            'has_full_description' => Str::length($description) >= config('hub.examples.full_description_min_length'),
            'category_external_ids' => array_values(array_unique(array_map(intval(...), (array) ($row['category_ids'] ?? [])))),
            'is_active_on_shop' => (bool) ($row['active'] ?? false),
            'created_on_shop_at' => $this->date($row['date_add'] ?? null),
        ];
    }

    /**
     * A raw sheet has the supplier's description as its name, in capitals, and no summary lines.
     *
     * @param  list<string>  $summaryLines
     */
    private function isWrittenSheet(string $name, string $reference, array $summaryLines): bool
    {
        if ($name === '' || count($summaryLines) < config('hub.examples.min_summary_lines')) {
            return false;
        }

        $withoutCode = $reference !== '' && Str::endsWith($name, $reference) ? trim(Str::beforeLast($name, $reference)) : $name;

        return ! (Str::upper($withoutCode) === $withoutCode && preg_match('/\p{L}{4,}/u', $withoutCode));
    }

    /**
     * A text exactly as it is written on the shop, markup included, to study how it is formatted.
     */
    private function original(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '' || str_starts_with($value, '0000')) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Sheets that are no longer on the shop, or that are raw again, stop being examples.
     *
     * @param  list<int>  $kept
     */
    private function removeMissing(Shop $shop, array $kept): int
    {
        $missing = $shop->catalogExamples()->pluck('external_id')->diff($kept);

        foreach ($missing->chunk(500) as $chunk) {
            $shop->catalogExamples()->whereIn('external_id', $chunk->all())->delete();
        }

        return $missing->count();
    }

    /**
     * How many written sheets sit in each category: it shows which categories are really in use.
     *
     * @param  array<int, int>  $sheetsPerCategory
     */
    private function saveCategoryCounts(Shop $shop, array $sheetsPerCategory): void
    {
        foreach ($shop->categories()->get(['id', 'external_id', 'catalog_sheets_count']) as $category) {
            $count = $sheetsPerCategory[$category->external_id] ?? 0;

            if ($category->catalog_sheets_count !== $count) {
                $category->update(['catalog_sheets_count' => $count]);
            }
        }
    }
}
