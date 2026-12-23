<?php

namespace App\Hub\Connectors;

use App\Hub\Signing\RequestSigner;
use App\Models\Shop;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

class PrestaShopConnector implements ShopConnector
{
    public function __construct(
        private readonly Shop $shop,
        private readonly RequestSigner $signer,
    ) {}

    public function events(int $afterId, int $limit): array
    {
        $data = $this->call('eventi', ['after' => $afterId, 'limit' => $limit]);

        return [
            'events' => array_values($data['events'] ?? []),
            'cursor' => (int) ($data['cursor'] ?? $afterId),
        ];
    }

    public function product(int $externalId): array
    {
        return $this->call('prodotto', ['id_product' => $externalId, 'id_lang' => $this->shop->language_id]);
    }

    public function catalog(int $afterId, int $limit): array
    {
        try {
            $data = $this->call('catalogo', ['after' => $afterId, 'limit' => $limit, 'id_lang' => $this->shop->language_id]);
        } catch (ConnectorException $exception) {
            if (str_contains($exception->getMessage(), 'unknown_action')) {
                throw new ConnectorException('Il modulo sul negozio non sa ancora elencare il catalogo: va aggiornato alla versione 1.1.0 o successiva.', previous: $exception);
            }

            throw $exception;
        }

        return [
            'products' => array_values($data['products'] ?? []),
            'cursor' => (int) ($data['cursor'] ?? $afterId),
            'more' => (bool) ($data['more'] ?? false),
        ];
    }

    public function dictionaries(): array
    {
        $data = $this->call('dizionari', ['id_lang' => $this->shop->language_id]);

        return [
            'categories' => array_values($data['categories'] ?? []),
            'features' => array_values($data['features'] ?? []),
            'brands' => array_values($data['brands'] ?? []),
        ];
    }

    public function apply(int $externalId, string $key, array $texts, array $categoryIds = [], array $featureValues = []): array
    {
        return $this->call('applica', [
            'id_product' => $externalId,
            'id_lang' => $this->shop->language_id,
            'key' => $key,
            'texts' => $texts,
            'add_categories' => array_values($categoryIds),
            'feature_values' => array_values($featureValues),
        ]);
    }

    public function restore(int $externalId): array
    {
        return $this->call('applica', [
            'id_product' => $externalId,
            'id_lang' => $this->shop->language_id,
            'restore' => true,
        ]);
    }

    public function setState(int $externalId, ?bool $active, string $reviewState): array
    {
        return $this->call('stato', array_filter([
            'id_product' => $externalId,
            'active' => $active,
            'review_state' => $reviewState,
        ], fn (mixed $value): bool => $value !== null));
    }

    public function health(): array
    {
        return $this->call('salute');
    }

    public function endpoint(): string
    {
        return rtrim($this->shop->base_url, '/').'/index.php?fc=module&module=zwhub&controller=api';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function call(string $action, array $payload = []): array
    {
        if (! $this->shop->hasSecret()) {
            throw new ConnectorException("Il negozio {$this->shop->name} non ha un segreto condiviso configurato.");
        }

        try {
            $body = json_encode(['action' => $action] + $payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new ConnectorException("Richiesta {$action} non serializzabile: {$exception->getMessage()}", previous: $exception);
        }

        try {
            $response = Http::withHeaders($this->signer->headers($this->shop->secret, $body))
                ->withBody($body, 'application/json')
                ->acceptJson()
                ->timeout(config('hub.shop.timeout'))
                ->post($this->endpoint());
        } catch (ConnectionException $exception) {
            throw new ConnectorException("Il negozio non risponde alla chiamata {$action}: {$exception->getMessage()}", previous: $exception);
        }

        if ($response->header('cf-mitigated') === 'challenge') {
            throw new ConnectorException("Cloudflare blocca la chiamata {$action}: serve una regola dedicata per l'indirizzo dell'hub.");
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new ConnectorException("Risposta non valida alla chiamata {$action} (HTTP {$response->status()}).");
        }

        if ($response->failed() || ($data['ok'] ?? false) !== true) {
            $error = is_string($data['error'] ?? null) ? $data['error'] : 'errore sconosciuto';

            throw new ConnectorException("Il negozio ha rifiutato la chiamata {$action}: {$error} (HTTP {$response->status()}).");
        }

        return is_array($data['data'] ?? null) ? $data['data'] : [];
    }
}
