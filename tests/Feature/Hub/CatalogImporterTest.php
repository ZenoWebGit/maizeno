<?php

namespace Tests\Feature\Hub;

use App\Enums\CategoryLabel;
use App\Hub\Connectors\ConnectorException;
use App\Hub\Sync\CatalogImporter;
use App\Jobs\ImportCatalog;
use App\Models\AuditLog;
use App\Models\CatalogExample;
use App\Models\Shop;
use App\Models\ShopCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class CatalogImporterTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_written_sheets_become_examples_and_raw_or_unreviewed_ones_stay_out(): void
    {
        $shop = Shop::factory()->create(['language_id' => 2]);
        $category = ShopCategory::factory()->for($shop)->label(CategoryLabel::Stable)->create(['external_id' => 44]);
        $unused = ShopCategory::factory()->for($shop)->create(['external_id' => 45]);

        $this->fakeShopModule(['catalogo' => ['more' => false, 'cursor' => 14, 'products' => [
            $this->row(10),
            $this->row(11, ['texts' => ['name' => 'TJM REG BABY CORDUROY SHIRT EXT '.$this->reference(11)]]),
            $this->row(12, ['review_state' => 'proposta_applicata']),
            $this->row(13, ['texts' => ['description_short' => '<p>Composizione: 100% cotone</p>']]),
            $this->row(14, ['active' => false, 'date_add' => '0000-00-00 00:00:00', 'texts' => ['description' => '<p>Acquista ora questa felpa.</p>']]),
        ]]]);

        $result = app(CatalogImporter::class)->import($shop);

        $this->assertSame(['read' => 5, 'kept' => 2, 'removed' => 0], $result);
        $this->assertSame([['action' => 'catalogo', 'after' => 0, 'limit' => 100, 'id_lang' => 2]], $this->moduleCalls);
        $this->assertSame([10, 14], $shop->catalogExamples()->orderBy('external_id')->pluck('external_id')->all());

        $example = $shop->catalogExamples()->where('external_id', 10)->sole();
        $this->assertSame($this->reference(10), $example->reference);
        $this->assertSame('Marca Prova', $example->brand);
        $this->assertSame('Felpa', $example->type);
        $this->assertSame('Felpa uomo con cappuccio '.$this->reference(10), $example->name);
        $this->assertSame(['Composizione: 80% cotone, 20% poliestere', 'Modello con cappuccio & zip', 'Tasca a marsupio', 'Vestibilità regolare'], $example->summary_lines);
        $this->assertStringStartsWith('Rinnova il tuo guardaroba con la felpa Marca Prova', $example->description);
        $this->assertStringNotContainsString('<', $example->description);
        $this->assertStringContainsString('<strong>felpa Marca Prova</strong>', $example->description_html);
        $this->assertStringStartsWith('<p>Composizione: 80% cotone', $example->summary_html);
        $this->assertSame('Felpa uomo Marca Prova con cappuccio. Scoprila ora.', $example->meta_description);
        $this->assertTrue($example->has_full_description);
        $this->assertSame([44, 10], $example->category_external_ids);
        $this->assertSame('2026-11-03 10:00:00', $example->created_on_shop_at->format('Y-m-d H:i:s'));

        $short = $shop->catalogExamples()->where('external_id', 14)->sole();
        $this->assertFalse($short->has_full_description);
        $this->assertFalse($short->is_active_on_shop);
        $this->assertNull($short->created_on_shop_at);

        $this->assertSame(2, $category->refresh()->catalog_sheets_count);
        $this->assertSame(0, $unused->refresh()->catalog_sheets_count);
        $this->assertNotNull($shop->refresh()->catalog_imported_at);
        $this->assertSame($result, AuditLog::query()->where('action', 'catalog_imported')->sole()->details);
    }

    public function test_the_catalog_is_read_page_after_page_and_sheets_no_longer_there_are_removed(): void
    {
        config(['hub.examples.page_size' => 2]);
        $shop = Shop::factory()->create();
        $gone = CatalogExample::factory()->for($shop)->create(['external_id' => 3]);
        $kept = CatalogExample::factory()->for($shop)->create(['external_id' => 20, 'name' => 'Nome vecchio']);
        $elsewhere = CatalogExample::factory()->create(['external_id' => 3]);

        $this->fakeShopModule(['catalogo' => fn (array $call): array => match ($call['after']) {
            0 => ['products' => [$this->row(10), $this->row(20)], 'cursor' => 20, 'more' => true],
            20 => ['products' => [$this->row(30)], 'cursor' => 30, 'more' => false],
        }]);

        $result = app(CatalogImporter::class)->import($shop);

        $this->assertSame(['read' => 3, 'kept' => 3, 'removed' => 1], $result);
        $this->assertSame([0, 20], array_column($this->moduleCallsTo('catalogo'), 'after'));
        $this->assertSame([10, 20, 30], $shop->catalogExamples()->orderBy('external_id')->pluck('external_id')->all());
        $this->assertSame($kept->id, $shop->catalogExamples()->where('external_id', 20)->sole()->id);
        $this->assertSame('Felpa uomo con cappuccio '.$this->reference(20), $kept->refresh()->name);
        $this->assertModelMissing($gone);
        $this->assertModelExists($elsewhere);
    }

    public function test_a_module_too_old_to_list_the_catalog_is_reported_in_plain_words(): void
    {
        $shop = Shop::factory()->create();
        CatalogExample::factory()->for($shop)->create();
        Http::fake(fn () => Http::response(['ok' => false, 'error' => 'unknown_action'], 400));

        try {
            app(CatalogImporter::class)->import($shop);
            $this->fail('La lettura doveva fermarsi.');
        } catch (ConnectorException $exception) {
            $this->assertSame('Il modulo sul negozio non sa ancora elencare il catalogo: va aggiornato alla versione 1.1.0 o successiva.', $exception->getMessage());
        }

        $this->assertSame(1, $shop->catalogExamples()->count());
        $this->assertNull($shop->refresh()->catalog_imported_at);
    }

    public function test_the_shop_page_starts_the_reading_in_the_queue_and_shows_how_it_went(): void
    {
        Queue::fake();
        $shop = Shop::factory()->create();
        CatalogExample::factory()->for($shop)->count(2)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.hub.shops.import-catalog', $shop))
            ->assertSessionHas('status', 'Lettura del catalogo avviata: gli esempi arrivano entro qualche minuto.');

        Queue::assertPushed(ImportCatalog::class, fn (ImportCatalog $job): bool => $job->shopId === $shop->id);

        $this->actingAs($admin)->get(route('admin.hub.shops.edit', $shop))
            ->assertSee('Leggi gli esempi dal catalogo')
            ->assertSee('Esempi dal catalogo: 2 schede, ultima lettura mai.')
            ->assertDontSee('non è riuscita');

        (new ImportCatalog($shop->id))->failed(new ConnectorException('Il negozio non risponde.'));

        $this->actingAs($admin)->get(route('admin.hub.shops.edit', $shop))
            ->assertSee("L'ultima lettura del catalogo non è riuscita: Il negozio non risponde.", false);
    }

    public function test_a_shop_that_is_switched_off_is_not_read(): void
    {
        Queue::fake();
        $shop = Shop::factory()->create(['is_active' => false]);
        $this->fakeShopModule();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.hub.shops.import-catalog', $shop))
            ->assertSessionHasErrors('shop');

        Queue::assertNothingPushed();

        (new ImportCatalog($shop->id))->handle(app(CatalogImporter::class));

        $this->assertSame([], $this->moduleCalls);
    }

    public function test_the_command_reads_one_shop_or_queues_all_the_active_ones(): void
    {
        $shop = Shop::factory()->create(['slug' => 'negozio-prova', 'name' => 'Negozio Prova']);
        Shop::factory()->create(['is_paused' => true]);
        $this->fakeShopModule(['catalogo' => ['products' => [$this->row(10)], 'cursor' => 10, 'more' => false]]);

        $this->artisan('hub:import-catalog', ['shop' => 'negozio-prova'])
            ->expectsOutputToContain('Negozio Prova: 1 prodotti letti, 1 schede tenute come esempi, 0 tolte.')
            ->assertSuccessful();

        Queue::fake();

        $this->artisan('hub:import-catalog', ['--queue' => true])->assertSuccessful();

        Queue::assertPushed(ImportCatalog::class, 1);
        Queue::assertPushed(ImportCatalog::class, fn (ImportCatalog $job): bool => $job->shopId === $shop->id);
    }

    private function reference(int $id): string
    {
        return "AB1C{$id}";
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function row(int $id, array $overrides = []): array
    {
        return array_replace_recursive([
            'id_product' => $id,
            'reference' => $this->reference($id),
            'active' => true,
            'brand' => 'Marca Prova',
            'default_category' => ['id' => 10, 'name' => 'Felpa'],
            'category_ids' => [44, 10],
            'review_state' => 'storico',
            'date_add' => '2026-11-03 10:00:00',
            'date_upd' => '2026-11-04 09:00:00',
            'texts' => [
                'name' => 'Felpa uomo con cappuccio '.$this->reference($id),
                'description_short' => '<p>Composizione: 80% cotone, 20% poliestere</p><p>Modello con cappuccio &amp; zip</p><p>Tasca a marsupio<br />Vestibilità regolare</p>',
                'description' => '<p>Rinnova il tuo guardaroba con la <strong>felpa Marca Prova</strong>. '.str_repeat('Si abbina a jeans e sneakers per il tempo libero. ', 18).'</p>',
                'meta_description' => 'Felpa uomo Marca Prova con cappuccio. Scoprila ora.',
            ],
        ], $overrides);
    }
}
