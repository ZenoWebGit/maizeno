<?php

namespace App\Console\Commands;

use App\Hub\Sync\EventPoller;
use App\Models\Shop;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

#[Signature('hub:poll')]
#[Description('Legge gli eventi dei negozi collegati e mette in coda i prodotti nuovi')]
class HubPoll extends Command
{
    public function handle(EventPoller $poller): int
    {
        $shops = Shop::query()->where('is_active', true)->where('is_paused', false)->get();

        foreach ($shops as $shop) {
            if (! $shop->hasSecret()) {
                $this->components->warn("{$shop->name}: segreto condiviso non configurato, salto.");

                continue;
            }

            try {
                $events = $poller->poll($shop);

                if ($shop->rewrites_sheets) {
                    $queued = $poller->dispatchSettled($shop);
                    $this->components->info("{$shop->name}: {$events} eventi, {$queued} prodotti in coda.");
                } else {
                    $read = $poller->collectSettled($shop);
                    $this->components->info("{$shop->name}: {$events} eventi, {$read} prodotti letti, nessuna scheda riscritta.");
                }
            } catch (Throwable $exception) {
                // One shop in trouble must not stop the others.
                $shop->update(['last_error' => Str::limit($exception->getMessage(), 1000), 'last_polled_at' => now()]);
                $this->components->error("{$shop->name}: {$exception->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
