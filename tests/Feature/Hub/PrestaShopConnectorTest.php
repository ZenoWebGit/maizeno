<?php

namespace Tests\Feature\Hub;

use App\Hub\Connectors\ConnectorException;
use App\Hub\Connectors\ConnectorFactory;
use App\Hub\Signing\RequestSigner;
use App\Models\Shop;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesShopModule;
use Tests\TestCase;
use ZwhubSignature;

require_once __DIR__.'/../../../prestashop/zwhub/classes/ZwhubSignature.php';

class PrestaShopConnectorTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_calls_are_posted_to_the_module_with_a_signature_the_module_accepts(): void
    {
        $shop = Shop::factory()->create(['base_url' => 'https://negozio.test/']);
        $this->fakeShopModule(['eventi' => ['events' => [['id' => 7, 'id_product' => 501, 'type' => 'product_add']], 'cursor' => 7]]);

        $result = app(ConnectorFactory::class)->for($shop)->events(3, 50);

        $this->assertSame(7, $result['cursor']);
        $this->assertCount(1, $result['events']);

        $request = $this->moduleRequests[0];
        $this->assertSame('https://negozio.test/index.php?fc=module&module=zwhub&controller=api', $request->url());
        $this->assertSame('POST', $request->method());
        $this->assertSame(['action' => 'eventi', 'after' => 3, 'limit' => 50], $this->moduleCalls[0]);
        $this->assertNull(ZwhubSignature::reject(
            $shop->secret,
            $request->header(RequestSigner::HEADER_TIMESTAMP)[0],
            $request->header(RequestSigner::HEADER_NONCE)[0],
            $request->header(RequestSigner::HEADER_SIGNATURE)[0],
            $request->body(),
        ));
    }

    public function test_apply_sends_texts_categories_and_feature_values(): void
    {
        $shop = Shop::factory()->create(['language_id' => 2]);
        $this->fakeShopModule(['applica' => ['fields_hash' => 'abc']]);

        $result = app(ConnectorFactory::class)->for($shop)->apply(501, 'key-1', ['name' => 'Camicia uomo X1'], [44, 45], [['id_feature' => 9, 'id_feature_value' => 90]]);

        $this->assertSame('abc', $result['fields_hash']);
        $this->assertSame([
            'action' => 'applica',
            'id_product' => 501,
            'id_lang' => 2,
            'key' => 'key-1',
            'texts' => ['name' => 'Camicia uomo X1'],
            'add_categories' => [44, 45],
            'feature_values' => [['id_feature' => 9, 'id_feature_value' => 90]],
        ], $this->moduleCalls[0]);
    }

    public function test_set_state_can_deactivate_and_can_leave_activation_untouched(): void
    {
        $shop = Shop::factory()->create();
        $this->fakeShopModule();
        $connector = app(ConnectorFactory::class)->for($shop);

        $connector->setState(501, false, 'in_attesa');
        $connector->setState(501, null, 'approvato');

        $this->assertSame(['action' => 'stato', 'id_product' => 501, 'active' => false, 'review_state' => 'in_attesa'], $this->moduleCalls[0]);
        $this->assertSame(['action' => 'stato', 'id_product' => 501, 'review_state' => 'approvato'], $this->moduleCalls[1]);
    }

    public function test_a_refusal_from_the_module_becomes_an_exception(): void
    {
        $shop = Shop::factory()->create();
        Http::fake(['*' => Http::response(['ok' => false, 'error' => 'signature_mismatch'], 401)]);

        $this->expectException(ConnectorException::class);
        $this->expectExceptionMessage('signature_mismatch');

        app(ConnectorFactory::class)->for($shop)->health();
    }

    public function test_a_cloudflare_challenge_is_reported_as_such(): void
    {
        $shop = Shop::factory()->create();
        Http::fake(['*' => Http::response('<html>Just a moment...</html>', 403, ['cf-mitigated' => 'challenge'])]);

        $this->expectException(ConnectorException::class);
        $this->expectExceptionMessage('Cloudflare');

        app(ConnectorFactory::class)->for($shop)->health();
    }

    public function test_a_shop_without_secret_is_never_called(): void
    {
        $shop = Shop::factory()->create(['secret' => null]);
        Http::fake();

        try {
            app(ConnectorFactory::class)->for($shop)->health();
            $this->fail('Attesa una eccezione.');
        } catch (ConnectorException $exception) {
            $this->assertStringContainsString('segreto', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_an_unknown_platform_has_no_connector(): void
    {
        $shop = Shop::factory()->create(['platform' => 'altro']);

        $this->expectException(ConnectorException::class);

        app(ConnectorFactory::class)->for($shop);
    }
}
