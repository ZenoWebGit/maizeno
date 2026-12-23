<?php

namespace Tests\Feature\Hub;

use App\Enums\CategoryLabel;
use App\Hub\Pipeline\ExampleFinder;
use App\Hub\Pipeline\PromptBuilder;
use App\Hub\Pipeline\ProposalChecker;
use App\Models\BrandSheet;
use App\Models\CatalogExample;
use App\Models\PromptPack;
use App\Models\Proposal;
use App\Models\Shop;
use App\Models\ShopCategory;
use App\Models\TrackedProduct;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * A test copy of a shop writes with the knowledge of the real shop, not with its own.
 */
class KnowledgeShopTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_shop_uses_its_own_knowledge_unless_it_points_to_another_shop(): void
    {
        $shop = Shop::factory()->create();

        $this->assertTrue($shop->knowledge()->is($shop));

        $copy = Shop::factory()->create(['knowledge_shop_id' => $shop->id]);

        $this->assertTrue($copy->knowledge()->is($shop));
    }

    public function test_the_copy_is_written_with_the_guide_the_labels_and_the_examples_of_the_real_shop(): void
    {
        [$real, $copy] = $this->shops();
        $product = TrackedProduct::factory()->for($copy)->create();
        $prompts = app(PromptBuilder::class);

        $system = $prompts->writeSystem($copy);

        $this->assertSame(3, $prompts->styleGuide($copy)['version']);
        $this->assertStringContainsString('Guida del negozio vero.', $system);
        $this->assertStringNotContainsString('Guida della copia.', $system);
        $this->assertStringContainsString('44 — Felpa con cappuccio', $system);
        // Labelled on the real shop, but missing on the copy: its id cannot be written there.
        $this->assertStringNotContainsString('Solo sul negozio vero', $system);

        $examples = app(ExampleFinder::class)->for($product);

        $this->assertSame(['Scheda del negozio vero'], array_column($examples, 'nome'));
        $this->assertStringContainsString('Scheda del negozio vero', $prompts->writeExamples($product));
    }

    public function test_the_categories_of_a_proposal_for_the_copy_are_checked_with_the_labels_of_the_real_shop(): void
    {
        [, $copy] = $this->shops();
        $product = TrackedProduct::factory()->for($copy)->create(['reference' => 'AB1C234567']);
        $fields = [...Proposal::factory()->make()->fields, 'secondary_category_ids' => [44]];
        $facts = [['key' => 'composition', 'value' => '80% cotone, 20% poliestere', 'source_url' => 'https://example.com/p', 'certainty' => 'certain']];
        $codes = fn (array $ids): array => array_column(app(ProposalChecker::class)->check($product, [...$fields, 'secondary_category_ids' => $ids], $facts), 'code');

        $this->assertNotContains('category_not_assignable', $codes([44]));
        $this->assertContains('category_not_assignable', $codes([45]));
        $this->assertContains('category_not_assignable', $codes([46]));
    }

    public function test_the_brand_notes_of_the_real_shop_reach_the_writer_of_the_copy(): void
    {
        [$real, $copy] = $this->shops();
        BrandSheet::factory()->for($real)->create(['notes' => 'Note del negozio vero.']);
        BrandSheet::factory()->for($copy)->create(['notes' => 'Note della copia.']);
        $product = TrackedProduct::factory()->for($copy)->create();

        $sheet = $copy->knowledge()->brandSheets()->where('name', $product->brand)->first();

        $this->assertSame('Note del negozio vero.', $sheet->notes);
    }

    /**
     * @return array{Shop, Shop}
     */
    private function shops(): array
    {
        $real = Shop::factory()->create();
        $copy = Shop::factory()->create(['knowledge_shop_id' => $real->id]);

        PromptPack::factory()->for($real)->create(['version' => 3, 'body' => 'Guida del negozio vero.']);
        PromptPack::factory()->for($copy)->create(['version' => 1, 'body' => 'Guida della copia.']);

        ShopCategory::factory()->for($real)->label(CategoryLabel::Stable)->create(['external_id' => 44, 'name' => 'Felpa con cappuccio']);
        ShopCategory::factory()->for($real)->label(CategoryLabel::Stable)->create(['external_id' => 45, 'name' => 'Solo sul negozio vero']);
        ShopCategory::factory()->for($real)->label(CategoryLabel::Promotional)->create(['external_id' => 46, 'name' => 'Saldi']);
        // On the copy the same categories exist but nobody labelled them.
        ShopCategory::factory()->for($copy)->create(['external_id' => 44, 'name' => 'Felpa con cappuccio']);
        ShopCategory::factory()->for($copy)->create(['external_id' => 46, 'name' => 'Saldi']);

        CatalogExample::factory()->for($real)->create(['name' => 'Scheda del negozio vero']);
        CatalogExample::factory()->for($copy)->create(['name' => 'Scheda della copia']);

        return [$real, $copy];
    }
}
