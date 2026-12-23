<?php

namespace Tests\Feature\Hub;

use App\Enums\ProductStatus;
use App\Hub\Pipeline\ExampleFinder;
use App\Hub\Pipeline\PromptBuilder;
use App\Hub\Pipeline\ProposalChecker;
use App\Models\CatalogExample;
use App\Models\Proposal;
use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExampleFinderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_the_closest_sheets_of_the_catalog_come_first(): void
    {
        $product = TrackedProduct::factory()->create();
        $sheet = fn (string $name, array $attributes = []) => CatalogExample::factory()->for($product->shop)->create(['name' => $name, ...$attributes]);

        $sheet('Altra marca, stesso tipo', ['brand' => 'Altra Marca']);
        $sheet('Stessa marca, altro tipo', ['type' => 'Jeans']);
        $sheet('Stessa marca e tipo');
        $sheet('Altra marca e altro tipo', ['brand' => 'Altra Marca', 'type' => 'Jeans']);
        CatalogExample::factory()->create(['name' => 'Altro negozio']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame(['Stessa marca e tipo', 'Altra marca, stesso tipo', 'Stessa marca, altro tipo'], array_column($examples, 'nome'));
        $this->assertSame(['marca', 'tipo', 'nome', 'riepilogo', 'descrizione'], array_keys($examples[0]));
        $this->assertSame('Altra Marca', $examples[1]['marca']);
    }

    public function test_sheets_approved_in_the_hub_come_before_the_ones_of_the_catalog(): void
    {
        $product = TrackedProduct::factory()->create();
        $approved = TrackedProduct::factory()->for($product->shop)->status(ProductStatus::Approved)->create();
        Proposal::factory()->for($approved, 'product')->create(['fields' => ['name' => 'Approvata nell\'hub', 'summary_lines' => ['Cappuccio'], 'description' => 'Testo approvato.']]);
        // The shop copy of an approved sheet is not used twice.
        CatalogExample::factory()->for($product->shop)->create(['external_id' => $approved->external_id, 'name' => 'Doppione']);
        CatalogExample::factory()->for($product->shop)->create(['external_id' => $product->external_id, 'name' => 'Sé stesso']);
        // A product the hub only reads, rewritten by hand on the shop, is a model like any other.
        $read = TrackedProduct::factory()->for($product->shop)->create();
        CatalogExample::factory()->for($product->shop)->create(['external_id' => $read->external_id, 'name' => 'Scritta a mano']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame(["Approvata nell'hub", 'Scritta a mano'], array_column($examples, 'nome'));
        $this->assertSame('Felpa', $examples[0]['tipo']);
    }

    public function test_the_description_of_an_example_keeps_its_bold_and_nothing_else(): void
    {
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->create([
            'description_html' => '<p>Scegli la <b class="x">felpa uomo</b> <strong>Marca Prova</strong> per il <em>tempo libero</em>.</p><p>Secondo paragrafo.</p>',
        ]);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame("Scegli la <strong>felpa uomo</strong> <strong>Marca Prova</strong> per il tempo libero.\n\nSecondo paragrafo.", $examples[0]['descrizione']);
    }

    public function test_short_descriptions_of_the_old_generation_are_not_shown_as_a_model(): void
    {
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->shortDescription()->count(2)->create(['created_on_shop_at' => now()]);
        CatalogExample::factory()->for($product->shop)->create(['name' => 'Scheda recente', 'created_on_shop_at' => now()->subYear()]);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertCount(3, $examples);
        $this->assertSame('Scheda recente', $examples[0]['nome']);
        $this->assertArrayHasKey('descrizione', $examples[0]);
        $this->assertArrayNotHasKey('descrizione', $examples[1]);
        $this->assertArrayNotHasKey('descrizione', $examples[2]);
        $this->assertNotEmpty($examples[1]['riepilogo']);
    }

    public function test_products_draw_different_examples_from_the_pool_and_a_retry_draws_the_same(): void
    {
        $shop = Shop::factory()->create();
        CatalogExample::factory()->for($shop)->count(12)->create();
        $products = TrackedProduct::factory()->for($shop)->count(6)->create();
        $finder = app(ExampleFinder::class);

        $draws = $products->map(fn (TrackedProduct $product): string => implode('|', array_column($finder->for($product), 'nome')));

        $this->assertGreaterThan(1, $draws->unique()->count());
        $this->assertSame($draws->first(), implode('|', array_column($finder->for($products->first()), 'nome')));
    }

    public function test_the_writer_receives_the_examples_and_is_told_not_to_reuse_their_data(): void
    {
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->create(['name' => 'Felpa uomo con cappuccio XY1Z000001']);
        $prompts = app(PromptBuilder::class);

        $this->assertStringContainsString('Felpa uomo con cappuccio XY1Z000001', $prompts->writeUser($product, [], null, null));
        $this->assertStringContainsString('i loro dati tecnici non valgono per questo prodotto', $prompts->writeSystem($product->shop));
    }

    public function test_a_new_description_is_compared_with_the_ones_written_by_hand_on_the_shop(): void
    {
        $product = TrackedProduct::factory()->create(['reference' => 'AB1C234567']);
        $description = 'Rinnova il tuo guardaroba con questa felpa dal taglio regolare. '.str_repeat('Si abbina a jeans e sneakers per il tempo libero. ', 18);
        CatalogExample::factory()->for($product->shop)->create(['description' => $description]);
        CatalogExample::factory()->for($product->shop)->create(['external_id' => $product->external_id, 'description' => 'Un capo essenziale: '.$description]);

        $codes = fn (string $text): array => array_column(app(ProposalChecker::class)->check($product, ['name' => 'Felpa uomo AB1C234567', 'description' => $text], []), 'code');

        $this->assertContains('description_same_opening', $codes($description));
        $this->assertContains('description_too_similar', $codes($description));
        $this->assertNotContains('description_same_opening', $codes('Un capo essenziale per le giornate fredde, da portare ogni giorno. '.str_repeat('Comoda e calda, con dettagli curati. ', 22)));
    }
}
