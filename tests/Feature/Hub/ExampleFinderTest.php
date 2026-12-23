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

    public function test_the_sheets_of_the_brand_come_first_and_the_same_type_before_the_others(): void
    {
        config(['hub.examples.min_with_description' => 0]);
        $product = TrackedProduct::factory()->create();
        $sheet = fn (string $name, array $attributes = []) => CatalogExample::factory()->for($product->shop)->create(['name' => $name, ...$attributes]);

        $sheet('Altra marca, stesso tipo', ['brand' => 'Altra Marca']);
        $sheet('Stessa marca, altro tipo', ['type' => 'Jeans']);
        $sheet('Stessa marca e tipo');
        $sheet('Altra marca e altro tipo', ['brand' => 'Altra Marca', 'type' => 'Jeans']);
        CatalogExample::factory()->create(['name' => 'Altro negozio']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame(['Stessa marca e tipo', 'Stessa marca, altro tipo', 'Altra marca, stesso tipo'], array_column($examples, 'nome'));
        $this->assertSame(['marca', 'tipo', 'nome', 'riepilogo', 'descrizione'], array_keys($examples[0]));
        $this->assertSame('Altra Marca', $examples[2]['marca']);
    }

    public function test_a_hundred_sheets_of_the_brand_are_passed_when_the_brand_has_them(): void
    {
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->count(70)->create(['type' => 'Jeans']);
        CatalogExample::factory()->for($product->shop)->count(40)->create();
        CatalogExample::factory()->for($product->shop)->count(5)->create(['brand' => 'Altra Marca']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertCount(100, $examples);
        $this->assertSame(['Marca Prova'], array_values(array_unique(array_column($examples, 'marca'))));
        $this->assertSame(array_fill(0, 40, 'Felpa'), array_slice(array_column($examples, 'tipo'), 0, 40));
        $this->assertSame('Jeans', $examples[40]['tipo']);
    }

    public function test_a_brand_with_few_sheets_is_completed_with_the_same_type_of_other_brands(): void
    {
        config(['hub.examples_per_request' => 5, 'hub.examples.min_with_description' => 0]);
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->count(2)->create(['type' => 'Jeans']);
        CatalogExample::factory()->for($product->shop)->count(4)->create(['brand' => 'Altra Marca']);
        CatalogExample::factory()->for($product->shop)->count(4)->create(['brand' => 'Altra Marca', 'type' => 'Jeans']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame(['Marca Prova', 'Marca Prova', 'Altra Marca', 'Altra Marca', 'Altra Marca'], array_column($examples, 'marca'));
        $this->assertSame(['Jeans', 'Jeans', 'Felpa', 'Felpa', 'Felpa'], array_column($examples, 'tipo'));
    }

    public function test_more_sheets_bring_a_description_when_the_ones_of_the_brand_have_too_few(): void
    {
        config(['hub.examples_per_request' => 4, 'hub.examples.min_with_description' => 2]);
        $product = TrackedProduct::factory()->create();
        CatalogExample::factory()->for($product->shop)->shortDescription()->count(6)->create();
        CatalogExample::factory()->for($product->shop)->create(['name' => 'Altro tipo, recente', 'brand' => 'Altra Marca', 'type' => 'Jeans', 'created_on_shop_at' => now()]);
        CatalogExample::factory()->for($product->shop)->create(['name' => 'Altro tipo, vecchia', 'brand' => 'Altra Marca', 'type' => 'Jeans', 'created_on_shop_at' => now()->subYears(2)]);
        CatalogExample::factory()->for($product->shop)->create(['name' => 'Stesso tipo', 'brand' => 'Altra Marca', 'created_on_shop_at' => now()->subYear()]);
        CatalogExample::factory()->create(['name' => 'Altro negozio']);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertCount(6, $examples);
        $this->assertSame(['Stesso tipo', 'Altro tipo, recente'], array_slice(array_column($examples, 'nome'), 4));
        $this->assertArrayNotHasKey('descrizione', $examples[0]);
        $this->assertArrayHasKey('descrizione', $examples[4]);
        $this->assertArrayHasKey('descrizione', $examples[5]);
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

    public function test_the_products_of_a_brand_and_type_share_the_same_examples(): void
    {
        $shop = Shop::factory()->create();
        CatalogExample::factory()->for($shop)->count(12)->create();
        CatalogExample::factory()->for($shop)->count(6)->create(['type' => 'Jeans']);
        $products = TrackedProduct::factory()->for($shop)->count(3)->create();
        $prompts = app(PromptBuilder::class);

        $texts = $products->map(fn (TrackedProduct $product): ?string => $prompts->writeExamples($product));

        $this->assertNotNull($texts->first());
        $this->assertCount(1, $texts->unique());
        $this->assertSame(18, substr_count($texts->first(), "\n{"));
    }

    public function test_the_writer_receives_the_examples_apart_from_the_product_and_is_told_not_to_reuse_their_data(): void
    {
        $product = TrackedProduct::factory()->create();
        $prompts = app(PromptBuilder::class);

        $this->assertNull($prompts->writeExamples($product));

        CatalogExample::factory()->for($product->shop)->create(['name' => 'Felpa uomo con cappuccio XY1Z000001']);

        $this->assertStringContainsString('"nome":"Felpa uomo con cappuccio XY1Z000001"', $prompts->writeExamples($product));
        $this->assertStringNotContainsString('XY1Z000001', $prompts->writeUser($product, [], null, null));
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
