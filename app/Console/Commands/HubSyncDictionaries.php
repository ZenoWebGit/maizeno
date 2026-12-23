<?php

namespace App\Console\Commands;

use App\Hub\Sync\DictionarySync;
use App\Models\Shop;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('hub:sync-dictionaries {shop? : Slug del negozio; senza, tutti i negozi attivi}')]
#[Description('Aggiorna categorie, specifiche e marche dei negozi collegati')]
class HubSyncDictionaries extends Command
{
    public function handle(DictionarySync $sync): int
    {
        $shops = Shop::query()
            ->where('is_active', true)
            ->when($this->argument('shop'), fn ($query, string $slug) => $query->where('slug', $slug))
            ->get();

        if ($shops->isEmpty()) {
            $this->components->warn('Nessun negozio da aggiornare.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($shops as $shop) {
            try {
                $result = $sync->sync($shop);

                $this->components->info("{$shop->name}: {$result['categories']} categorie ({$result['new_categories']} nuove), {$result['features']} specifiche, {$result['new_brands']} marche nuove.");
            } catch (Throwable $exception) {
                $failed = true;
                $this->components->error("{$shop->name}: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
