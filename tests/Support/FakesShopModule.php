<?php

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Stands in for the shop module: answers the signed calls of the hub and records them.
 */
trait FakesShopModule
{
    /** @var list<array<string, mixed>> */
    protected array $moduleCalls = [];

    /** @var list<Request> */
    protected array $moduleRequests = [];

    /**
     * @param  array<string, array<string, mixed>|callable>  $handlers  Data returned per action.
     */
    protected function fakeShopModule(array $handlers = []): void
    {
        Http::preventStrayRequests();

        Http::fake(function (Request $request) use ($handlers) {
            $body = json_decode($request->body(), true);

            $this->moduleRequests[] = $request;
            $this->moduleCalls[] = $body;

            $handler = $handlers[$body['action']] ?? [];
            $data = is_callable($handler) ? $handler($body) : $handler;

            return Http::response(['ok' => true, 'data' => $data]);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function moduleCallsTo(string $action): array
    {
        return array_values(array_filter($this->moduleCalls, fn (array $call): bool => $call['action'] === $action));
    }

    /**
     * @return array<string, mixed>
     */
    protected function shopSnapshot(array $overrides = []): array
    {
        return array_replace_recursive([
            'id_product' => 501,
            'reference' => 'DM0DM23517',
            'active' => true,
            'brand' => ['id' => 3, 'name' => 'Marca Prova'],
            'default_category' => ['id' => 10, 'name' => 'Camicia'],
            'categories' => [['id' => 10, 'name' => 'Camicia']],
            'features' => [
                ['id_feature' => 1, 'name' => 'Reparto', 'id_feature_value' => 11, 'value' => 'Uomo'],
                ['id_feature' => 5, 'name' => 'Materiale', 'id_feature_value' => 51, 'value' => '100% CO'],
            ],
            'attributes' => ['Taglia' => ['S', 'M'], 'Colore' => ['Blu']],
            'images' => [['id' => 1, 'url' => 'https://negozio.test/img/1.jpg']],
            'texts' => [
                'name' => 'TJM REG BABY CORDUROY SHIRT EXT',
                'description_short' => 'TJM REG BABY CORDUROY SHIRT EXT',
                'description' => '',
                'meta_title' => 'Camicia Marca Prova',
                'meta_description' => '',
                'link_rewrite' => 'tjm-reg-baby-corduroy-shirt-ext',
            ],
        ], $overrides);
    }
}
