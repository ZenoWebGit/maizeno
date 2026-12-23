<?php

namespace Tests\Feature\Hub;

use App\Enums\CategoryLabel;
use App\Hub\Sync\DictionarySync;
use App\Models\BrandSheet;
use App\Models\Shop;
use App\Models\ShopCategory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class DictionarySyncTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_new_categories_are_born_unclassified_and_labels_given_by_people_survive(): void
    {
        $shop = Shop::factory()->create();
        ShopCategory::factory()->for($shop)->label(CategoryLabel::Stable)->create(['external_id' => 44, 'name' => 'Vecchio nome']);
        ShopCategory::factory()->for($shop)->label(CategoryLabel::Promotional)->create(['external_id' => 77, 'name' => 'Black Friday']);
        BrandSheet::factory()->for($shop)->create(['name' => 'Marca Prova', 'official_domains' => ['example.com']]);

        $this->fakeShopModule(['dizionari' => [
            'categories' => [
                ['id' => 44, 'id_parent' => 10, 'name' => 'Camicia di velluto', 'path' => 'Uomo > Camicia di velluto', 'active' => true],
                ['id' => 88, 'id_parent' => 2, 'name' => 'Vibes Autunnali', 'path' => 'Vibes Autunnali', 'active' => true],
            ],
            'features' => [['id' => 9, 'name' => 'Specifica Prodotto', 'values' => [['id' => 90, 'value' => 'Camicia di velluto']]]],
            'brands' => [['id' => 3, 'name' => 'marca prova'], ['id' => 4, 'name' => 'Marca Nuova']],
        ]]);

        $result = app(DictionarySync::class)->sync($shop);

        $this->assertSame(['categories' => 2, 'new_categories' => 1, 'features' => 1, 'new_brands' => 1], $result);

        $renamed = $shop->categories()->where('external_id', 44)->sole();
        $this->assertSame('Camicia di velluto', $renamed->name);
        $this->assertSame(CategoryLabel::Stable, $renamed->label);
        $this->assertSame(10, $renamed->parent_external_id);

        $this->assertSame(CategoryLabel::Unclassified, $shop->categories()->where('external_id', 88)->sole()->label);
        $this->assertFalse($shop->categories()->where('external_id', 77)->sole()->is_active);

        $this->assertSame(['Marca Nuova', 'Marca Prova'], $shop->brandSheets()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['example.com'], $shop->brandSheets()->where('name', 'Marca Prova')->sole()->official_domains);
        $this->assertSame('Specifica Prodotto', $shop->refresh()->feature_dictionary[0]['name']);
        $this->assertNotNull($shop->dictionaries_synced_at);
    }
}
