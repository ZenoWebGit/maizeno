<?php

namespace App\Console\Commands;

use App\Hub\Sync\CatalogImporter;
use App\Jobs\ImportCatalog;
use App\Models\Shop;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('hub:import-catalog {shop? : Slug del negozio; senza, tutti i negozi attivi e non in pausa} {--queue : Mette il lavoro in coda invece di eseguirlo subito}')]
#[Description('Legge dai negozi le schede già scritte, da usare come esempi')]
class HubImportCatalog extends Command
{
    public function handle(CatalogImporter $importer): int
    {
        $shops = Shop::query()
            ->where('is_active', true)
            ->when($this->argument('shop'), fn ($query, string $slug) => $query->where('slug', $slug))
            ->get()
            ->filter(fn (Shop $shop): bool => $this->argument('shop') ? $shop->hasSecret() : $shop->canBePolled());

        if ($shops->isEmpty()) {
            $this->components->warn('Nessun negozio da leggere.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($shops as $shop) {
            if ($this->option('queue')) {
                ImportCatalog::dispatch($shop->id);
                $this->components->info("{$shop->name}: lettura del catalogo messa in coda.");

                continue;
            }

            try {
                $result = $importer->import($shop);

                $this->components->info("{$shop->name}: {$result['read']} prodotti letti, {$result['kept']} schede tenute come esempi, {$result['removed']} tolte.");
            } catch (Throwable $exception) {
                $failed = true;
                $this->components->error("{$shop->name}: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
