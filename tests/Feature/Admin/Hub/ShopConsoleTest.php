<?php

namespace Tests\Feature\Admin\Hub;

use App\Enums\AutonomyLevel;
use App\Enums\CategoryLabel;
use App\Models\AuditLog;
use App\Models\BrandSheet;
use App\Models\Shop;
use App\Models\ShopCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class ShopConsoleTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_non_admins_cannot_manage_shops(): void
    {
        $shop = Shop::factory()->create();

        $this->get(route('admin.hub.shops.index'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());

        $this->get(route('admin.hub.shops.index'))->assertForbidden();
        $this->post(route('admin.hub.shops.store'), $this->payload())->assertForbidden();
        $this->put(route('admin.hub.shops.update', $shop), $this->payload())->assertForbidden();
        $this->patch(route('admin.hub.shops.categories.update', $shop), ['labels' => []])->assertForbidden();
    }

    public function test_creating_a_shop_generates_a_secret_shown_once_and_stored_encrypted(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->post(route('admin.hub.shops.store'), $this->payload());

        $shop = Shop::query()->sole();
        $response->assertRedirect(route('admin.hub.shops.edit', $shop));
        $secret = session('generated_secret');

        $this->assertSame(64, strlen($secret));
        $this->assertSame($secret, $shop->secret);
        $this->assertNotSame($secret, DB::table('shops')->value('secret'));
        $this->assertSame(AutonomyLevel::Simulation, $shop->autonomy_level);
        $this->assertSame('prestashop', $shop->platform);

        $this->get(route('admin.hub.shops.edit', $shop))->assertSee($secret);
        $this->get(route('admin.hub.shops.edit', $shop))->assertDontSee($secret);
        $this->get(route('admin.hub.shops.index'))->assertDontSee($secret);
    }

    public function test_a_shop_address_must_be_https(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.hub.shops.store'), $this->payload(['base_url' => 'http://negozio.test']))
            ->assertSessionHasErrors('base_url');

        $this->assertSame(0, Shop::query()->count());
    }

    public function test_the_header_shows_the_logo_of_the_shop_or_its_name(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $shop = Shop::factory()->create(['name' => 'Negozio Prova']);

        $this->put(route('admin.hub.shops.update', $shop), $this->payload(['name' => 'Negozio Prova', 'logo_url' => 'http://negozio.test/logo.png']))
            ->assertSessionHasErrors('logo_url');

        $this->get(route('admin.hub.products.index'))
            ->assertOk()
            ->assertSee('<title>Schede prodotto · Negozio Prova</title>', false)
            ->assertDontSee('<img src="https://negozio.test/logo.png"', false);

        $this->put(route('admin.hub.shops.update', $shop), $this->payload(['name' => 'Negozio Prova', 'logo_url' => 'https://negozio.test/logo.png']))
            ->assertSessionHasNoErrors();

        $this->get(route('admin.hub.products.index'))
            ->assertSee('<img src="https://negozio.test/logo.png" alt="Negozio Prova"', false);
    }

    public function test_with_several_shops_the_header_follows_the_shop_of_the_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $first = Shop::factory()->create(['logo_url' => 'https://primo.test/logo.png']);
        $second = Shop::factory()->create(['logo_url' => 'https://secondo.test/logo.png']);

        $this->get(route('admin.hub.shops.index'))
            ->assertDontSee('https://primo.test/logo.png')
            ->assertDontSee('https://secondo.test/logo.png');

        $this->get(route('admin.hub.shops.categories.index', $second))
            ->assertSee('https://secondo.test/logo.png')
            ->assertDontSee('https://primo.test/logo.png');

        $this->get(route('admin.hub.products.index', ['shop' => $first->id]))
            ->assertSee('https://primo.test/logo.png');
    }

    public function test_updating_keeps_the_secret_unless_a_new_one_is_asked_and_logs_level_changes(): void
    {
        $shop = Shop::factory()->create();
        $secret = $shop->secret;
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.hub.shops.update', $shop), $this->payload(['slug' => $shop->slug, 'autonomy_level' => 1]))
            ->assertSessionMissing('generated_secret');

        $this->assertSame($secret, $shop->refresh()->secret);
        $this->assertSame(AutonomyLevel::FullReview, $shop->autonomy_level);
        $this->assertSame(['from' => 0, 'to' => 1], AuditLog::query()->where('action', 'autonomy_level_changed')->sole()->details);

        $this->put(route('admin.hub.shops.update', $shop), $this->payload(['slug' => $shop->slug, 'autonomy_level' => 1, 'regenerate_secret' => '1']))
            ->assertSessionHas('generated_secret');

        $this->assertNotSame($secret, $shop->refresh()->secret);
    }

    public function test_a_copy_can_take_its_knowledge_from_a_real_shop_but_not_from_itself_or_from_another_copy(): void
    {
        $real = Shop::factory()->create(['name' => 'Negozio Vero']);
        $copy = Shop::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $save = fn (Shop $shop, mixed $source) => $this->put(route('admin.hub.shops.update', $shop), $this->payload(['slug' => $shop->slug, 'knowledge_shop_id' => $source]));

        $this->get(route('admin.hub.shops.edit', $copy))->assertSee('Dizionario ed esempi')->assertSee('Negozio Vero');

        $save($copy, $real->id)->assertSessionHasNoErrors();
        $this->assertSame($real->id, $copy->refresh()->knowledge_shop_id);
        $this->get(route('admin.hub.shops.edit', $copy))->assertSee('vengono da Negozio Vero');

        $save($copy, $copy->id)->assertSessionHasErrors('knowledge_shop_id');
        $save($real, $copy->id)->assertSessionHasErrors('knowledge_shop_id');

        $save($copy, '')->assertSessionHasNoErrors();
        $this->assertNull($copy->refresh()->knowledge_shop_id);
    }

    public function test_a_changed_style_guide_becomes_a_new_version_and_an_empty_one_goes_back_to_the_default(): void
    {
        $shop = Shop::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $payload = fn (string $guide): array => $this->payload(['slug' => $shop->slug, 'style_guide' => $guide]);

        $this->put(route('admin.hub.shops.update', $shop), $payload('Prima guida'));
        $this->put(route('admin.hub.shops.update', $shop), $payload('Prima guida'));
        $this->put(route('admin.hub.shops.update', $shop), $payload('Seconda guida'));

        $this->assertSame([1, 2], $shop->promptPacks()->orderBy('version')->pluck('version')->all());
        $this->assertSame('Seconda guida', $shop->activePromptPack->body);

        $this->put(route('admin.hub.shops.update', $shop), $payload(''));

        $this->assertNull($shop->refresh()->activePromptPack);
        $this->assertSame(2, $shop->promptPacks()->count());
    }

    public function test_the_connection_check_reports_what_the_module_answers(): void
    {
        $shop = Shop::factory()->create();
        $this->fakeShopModule(['salute' => ['module_version' => '1.0.0', 'queue_length' => 3, 'writes_enabled' => false]]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.hub.shops.check', $shop))
            ->assertSessionHas('status', 'Il modulo risponde: versione 1.0.0, 3 eventi in coda, scritture bloccate sul negozio.');
    }

    public function test_a_new_shop_is_only_read_until_rewriting_is_switched_on(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.hub.shops.store'), $this->payload(['slug' => 'solo-lettura']));
        $shop = Shop::query()->where('slug', 'solo-lettura')->sole();

        $this->assertFalse($shop->rewrites_sheets);
        $this->actingAs($admin)->get(route('admin.hub.shops.index'))->assertSee('Sola lettura');

        $this->actingAs($admin)->put(route('admin.hub.shops.update', $shop), $this->payload(['slug' => 'solo-lettura', 'rewrites_sheets' => '1']));

        $this->assertTrue($shop->refresh()->rewrites_sheets);
        $this->actingAs($admin)->get(route('admin.hub.shops.index'))->assertDontSee('Sola lettura');
    }

    public function test_category_labels_are_saved_only_for_the_shop_in_the_address(): void
    {
        $shop = Shop::factory()->create();
        $other = Shop::factory()->create();
        ShopCategory::factory()->for($shop)->create(['external_id' => 44, 'name' => 'Felpa con cappuccio']);
        ShopCategory::factory()->for($shop)->create(['external_id' => 77, 'name' => 'Black Friday']);
        ShopCategory::factory()->for($other)->create(['external_id' => 44]);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.hub.shops.categories.index', $shop))->assertOk()->assertSee('Felpa con cappuccio')->assertSee('Black Friday');

        $this->patch(route('admin.hub.shops.categories.update', $shop), ['labels' => [44 => 'stable', 77 => 'promotional']])
            ->assertSessionHas('status', '2 categorie aggiornate.');

        $this->assertSame(CategoryLabel::Stable, $shop->categories()->where('external_id', 44)->sole()->label);
        $this->assertSame(CategoryLabel::Promotional, $shop->categories()->where('external_id', 77)->sole()->label);
        $this->assertSame(CategoryLabel::Unclassified, $other->categories()->sole()->label);

        $this->patch(route('admin.hub.shops.categories.update', $shop), ['labels' => [44 => 'inventata']])->assertSessionHasErrors('labels.44');
    }

    public function test_brand_domains_are_cleaned_and_a_brand_of_another_shop_is_not_reachable(): void
    {
        $shop = Shop::factory()->create();
        $brand = BrandSheet::factory()->for($shop)->create(['official_domains' => []]);
        $foreign = BrandSheet::factory()->for(Shop::factory())->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.hub.shops.brands.index', $shop))->assertOk()->assertSee('Marca Prova');
        $this->get(route('admin.hub.shops.brands.edit', [$shop, $brand]))->assertOk();
        $this->get(route('admin.hub.shops.brands.edit', [$shop, $foreign]))->assertNotFound();

        $this->patch(route('admin.hub.shops.brands.update', [$shop, $brand]), [
            'official_domains' => "https://www.Example.com/it/uomo\n*.finto.com\nexample.com\nnon un dominio",
            'retailer_domains' => 'rivenditore.it, altro.it',
            'notes' => 'Imbottitura sempre da verificare',
            'autonomy_level' => '1',
        ])->assertRedirect(route('admin.hub.shops.brands.index', $shop));

        $brand->refresh();
        $this->assertSame(['example.com'], $brand->official_domains);
        $this->assertSame(['rivenditore.it', 'altro.it'], $brand->retailer_domains);
        $this->assertSame(1, $brand->autonomy_level);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Negozio Prova',
            'slug' => 'negozio-prova',
            'base_url' => 'https://negozio.test',
            'admin_url' => '',
            'language_id' => 1,
            'autonomy_level' => 0,
            'spec_feature_name' => 'Specifica Prodotto',
            'daily_token_limit' => '',
            'is_active' => '1',
            'is_paused' => '0',
            'style_guide' => '',
            ...$overrides,
        ];
    }
}
