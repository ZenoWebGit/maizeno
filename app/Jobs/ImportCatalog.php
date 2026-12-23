<?php

namespace App\Jobs;

use App\Hub\Sync\CatalogImporter;
use App\Models\AuditLog;
use App\Models\Shop;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class ImportCatalog implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 900;

    public function __construct(public int $shopId) {}

    public function uniqueId(): string
    {
        return (string) $this->shopId;
    }

    public function handle(CatalogImporter $importer): void
    {
        $shop = Shop::query()->find($this->shopId);

        if ($shop === null || ! $shop->is_active || ! $shop->hasSecret()) {
            return;
        }

        $importer->import($shop);
    }

    public function failed(?Throwable $exception): void
    {
        $shop = Shop::query()->find($this->shopId);

        if ($shop === null) {
            return;
        }

        AuditLog::record('catalog_import_failed', shop: $shop, details: ['error' => Str::limit((string) $exception?->getMessage(), 500)]);
    }
}
