<?php

namespace Tests\Feature\Admin\Hub;

use App\Models\CatalogExample;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CatalogExampleExportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_an_admin_reads_the_examples_of_a_shop_page_after_page(): void
    {
        $shop = Shop::factory()->create();
        CatalogExample::factory()->for($shop)->create(['external_id' => 30, 'name' => 'Felpa uomo ABC30']);
        CatalogExample::factory()->for($shop)->create([
            'external_id' => 10,
            'name' => 'Felpa uomo ABC10',
            'summary_html' => '<p>Composizione: 100% cotone</p>',
            'description_html' => '<p>La <strong>felpa Marca Prova</strong> per il tempo libero.</p>',
            'meta_description' => 'Felpa uomo Marca Prova. Scoprila ora.',
            'created_on_shop_at' => '2026-03-04 10:00:00',
        ]);
        CatalogExample::factory()->for($shop)->create(['external_id' => 20]);
        CatalogExample::factory()->create(['external_id' => 15]);

        $admin = User::factory()->admin()->create();

        $first = $this->actingAs($admin)->getJson(route('admin.hub.shops.catalog-examples.index', [$shop, 'limit' => 2]));

        $first->assertOk()
            ->assertJsonPath('more', true)
            ->assertJsonPath('cursor', 20)
            ->assertJsonCount(2, 'examples')
            ->assertJsonPath('examples.0.id', 10)
            ->assertJsonPath('examples.0.name', 'Felpa uomo ABC10')
            ->assertJsonPath('examples.0.summary_html', '<p>Composizione: 100% cotone</p>')
            ->assertJsonPath('examples.0.description_html', '<p>La <strong>felpa Marca Prova</strong> per il tempo libero.</p>')
            ->assertJsonPath('examples.0.meta_description', 'Felpa uomo Marca Prova. Scoprila ora.')
            ->assertJsonPath('examples.0.created', '2026-03-04')
            ->assertJsonPath('examples.1.id', 20);

        $second = $this->actingAs($admin)->getJson(route('admin.hub.shops.catalog-examples.index', [$shop, 'limit' => 2, 'after' => 20]));

        $second->assertOk()
            ->assertJsonPath('more', false)
            ->assertJsonPath('cursor', 30)
            ->assertJsonCount(1, 'examples')
            ->assertJsonPath('examples.0.id', 30);
    }

    public function test_who_is_not_an_admin_does_not_read_the_examples(): void
    {
        $shop = Shop::factory()->create();

        $this->actingAs(User::factory()->create())
            ->getJson(route('admin.hub.shops.catalog-examples.index', $shop))
            ->assertForbidden();

        auth()->logout();

        $this->getJson(route('admin.hub.shops.catalog-examples.index', $shop))->assertUnauthorized();
    }
}
