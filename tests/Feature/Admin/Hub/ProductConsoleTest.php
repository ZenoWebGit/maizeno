<?php

namespace Tests\Feature\Admin\Hub;

use App\Enums\AutonomyLevel;
use App\Enums\CategoryLabel;
use App\Enums\ProductStatus;
use App\Jobs\ProcessProduct;
use App\Models\Proposal;
use App\Models\Shop;
use App\Models\ShopCategory;
use App\Models\TrackedProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class ProductConsoleTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_guests_and_non_admins_cannot_reach_the_console(): void
    {
        $product = TrackedProduct::factory()->create();

        $this->get(route('admin.hub.products.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.hub.products.approve', $product))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create());

        $this->get(route('admin.hub.products.index'))->assertForbidden();
        $this->get(route('admin.hub.products.show', $product))->assertForbidden();
        $this->post(route('admin.hub.products.process', $product))->assertForbidden();
    }

    public function test_the_list_opens_on_products_awaiting_review_with_the_day_counters(): void
    {
        $shop = Shop::factory()->create();
        $inReview = $this->productWithProposal($shop, ProductStatus::InReview, ['reference' => 'REV0000001', 'reasons' => ['Composizione non verificata'], 'needs_garment_check' => true, 'score' => 71]);
        TrackedProduct::factory()->for($shop)->status(ProductStatus::Approved)->create(['reference' => 'APP0000001', 'approved_at' => now()]);
        TrackedProduct::factory()->for($shop)->status(ProductStatus::Historical)->create(['reference' => 'HIS0000001', 'detected_at' => now()->subYear()]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.hub.products.index'));

        $response->assertOk();
        $response->assertSee('REV0000001');
        $response->assertSee('Composizione non verificata');
        $response->assertSee('Da verificare con il capo in mano');
        $response->assertSee($inReview->latestProposal->fields['name']);
        $response->assertDontSee('APP0000001');
        $response->assertDontSee('HIS0000001');
        $response->assertViewHas('counters', ['detected' => 2, 'processed' => 0, 'review' => 1, 'approved' => 1]);
    }

    public function test_the_list_can_be_filtered(): void
    {
        $shop = Shop::factory()->create();
        $other = Shop::factory()->create();
        TrackedProduct::factory()->for($shop)->status(ProductStatus::Approved)->create(['reference' => 'APP0000001', 'brand' => 'Alfa']);
        TrackedProduct::factory()->for($shop)->status(ProductStatus::Error)->create(['reference' => 'ERR0000001', 'brand' => 'Beta']);
        TrackedProduct::factory()->for($other)->status(ProductStatus::Approved)->create(['reference' => 'OTH0000001', 'brand' => 'Alfa']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.hub.products.index', ['filter' => 'approved', 'shop' => $shop->id]))
            ->assertSee('APP0000001')->assertDontSee('ERR0000001')->assertDontSee('OTH0000001');
        $this->get(route('admin.hub.products.index', ['filter' => 'errors']))
            ->assertSee('ERR0000001')->assertDontSee('APP0000001');
        $this->get(route('admin.hub.products.index', ['filter' => 'all', 'brand' => 'Alfa']))
            ->assertSee('APP0000001')->assertSee('OTH0000001')->assertDontSee('ERR0000001');
    }

    public function test_the_review_page_shows_source_data_next_to_the_proposal(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create(['admin_url' => 'https://negozio.test/admin123']);
        ShopCategory::factory()->for($shop)->label(CategoryLabel::Stable)->create(['external_id' => 44, 'name' => 'Felpa con cappuccio']);
        $product = $this->productWithProposal($shop, ProductStatus::InReview, [], [
            'facts' => [['key' => 'composition', 'value' => '80% cotone', 'source_url' => 'https://example.com/p', 'certainty' => 'certain']],
            'doubts' => [['question' => 'Il cappuccio è staccabile?', 'topic' => 'other']],
            'issues' => [['code' => 'meta_description_length', 'severity' => 'warning', 'message' => 'La meta descrizione è corta.']],
        ]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.hub.products.show', $product));

        $response->assertOk();
        $response->assertSee('FELPA REG HOODIE LOGO');
        $response->assertSee('Felpa uomo con cappuccio e logo AB1C234567');
        $response->assertSee('https://example.com/p');
        $response->assertSee('Il cappuccio è staccabile?');
        $response->assertSee('La meta descrizione è corta.');
        $response->assertSee('Felpa con cappuccio');
        $response->assertSee('Approva e attiva');
        $response->assertSee('https://negozio.test/admin123/index.php/sell/catalog/products/'.$product->external_id);
        $response->assertDontSee('è in simulazione');
    }

    public function test_in_simulation_the_review_page_says_nothing_is_written(): void
    {
        $product = $this->productWithProposal(Shop::factory()->create(), ProductStatus::ProposalReady);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.hub.products.show', $product));

        $response->assertSee('è in simulazione');
        $response->assertSee('Approva la proposta');
        $response->assertDontSee('Approva e attiva');
        $response->assertDontSee('Ripristina l&#039;originale', false);
    }

    public function test_text_from_the_shop_and_from_the_model_is_escaped(): void
    {
        $product = $this->productWithProposal(Shop::factory()->create(), ProductStatus::ProposalReady, [], [
            'doubts' => [['question' => '<script>alert(1)</script>', 'topic' => 'other']],
        ]);
        $product->update(['snapshot' => [...$product->snapshot, 'texts' => ['name' => '<img src=x onerror=alert(2)>']]]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.hub.products.show', $product));

        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('<img src=x onerror=alert(2)>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_approving_from_the_console_writes_the_corrected_sheet_and_moves_to_the_next_one(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        ShopCategory::factory()->for($shop)->label(CategoryLabel::Stable)->create(['external_id' => 44]);
        $product = $this->productWithProposal($shop, ProductStatus::InReview, ['external_id' => 501]);
        $next = $this->productWithProposal($shop, ProductStatus::InReview, ['external_id' => 502]);
        $this->fakeShopModule(['applica' => ['fields_hash' => 'h']]);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.hub.products.approve', $product), [
            'name' => 'Felpa uomo con zip AB1C234567',
            'summary' => "Composizione: 100% cotone\r\n\r\n  Zip intera  \r\nVestibilità regolare",
            'description' => 'Descrizione corretta a mano.',
            'meta_description' => 'Meta corretta a mano.',
            'secondary_category_ids' => ['44'],
            'activate' => '1',
            'seconds_spent' => '42',
        ]);

        $response->assertRedirect(route('admin.hub.products.show', $next));
        $this->assertSame(ProductStatus::Approved, $product->refresh()->status);
        $this->assertSame($admin->id, $product->approved_by);

        $apply = $this->moduleCallsTo('applica')[0];
        $this->assertSame(501, $apply['id_product']);
        $this->assertSame('<p>Composizione: 100% cotone</p><p>Zip intera</p><p>Vestibilità regolare</p>', $apply['texts']['description_short']);
        $this->assertSame([44], $apply['add_categories']);
        $this->assertTrue($this->moduleCallsTo('stato')[0]['active']);

        $review = $product->latestProposal->reviews()->sole();
        $this->assertSame(42, $review->seconds_spent);
        $this->assertContains('summary_lines', array_keys($review->changes));
    }

    public function test_a_shop_error_during_approval_keeps_the_product_in_review(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        $product = $this->productWithProposal($shop, ProductStatus::InReview);
        Http::fake(['*' => Http::response(['ok' => false, 'error' => 'writes_disabled'], 403)]);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.hub.products.show', $product))
            ->post(route('admin.hub.products.approve', $product), [
                'name' => 'Felpa uomo AB1C234567', 'summary' => 'Riga', 'description' => 'Testo', 'meta_description' => 'Meta', 'activate' => '1',
            ]);

        $response->assertRedirect(route('admin.hub.products.show', $product));
        $response->assertSessionHasErrors('review');
        $this->assertSame(ProductStatus::InReview, $product->refresh()->status);
        $this->assertSame(0, $product->latestProposal->reviews()->count());
    }

    public function test_a_product_that_is_not_awaiting_review_cannot_be_approved(): void
    {
        $product = $this->productWithProposal(Shop::factory()->create(), ProductStatus::Approved);
        Http::fake();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.hub.products.approve', $product), ['name' => 'X', 'summary' => 'Y', 'description' => 'Z', 'meta_description' => 'W'])
            ->assertSessionHasErrors('review');

        Http::assertNothingSent();
    }

    public function test_sending_back_needs_a_note_and_queues_a_new_attempt(): void
    {
        Queue::fake();
        $product = $this->productWithProposal(Shop::factory()->create(), ProductStatus::ProposalReady);
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.hub.products.send-back', $product), ['note' => ''])->assertSessionHasErrors('note');
        Queue::assertNothingPushed();

        $this->post(route('admin.hub.products.send-back', $product), ['note' => 'Manca la zip'])
            ->assertRedirect(route('admin.hub.products.index'));

        $this->assertSame(ProductStatus::Queued, $product->refresh()->status);
        Queue::assertPushed(ProcessProduct::class, fn (ProcessProduct $job): bool => $job->note === 'Manca la zip');
    }

    public function test_restore_is_refused_when_nothing_was_written_on_the_shop(): void
    {
        $product = $this->productWithProposal(Shop::factory()->level(AutonomyLevel::FullReview)->create(), ProductStatus::InReview);
        Http::fake();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.hub.products.restore', $product))
            ->assertSessionHasErrors('review');

        Http::assertNothingSent();
        $this->assertSame(ProductStatus::InReview, $product->refresh()->status);
    }

    public function test_process_now_queues_a_historical_product_once(): void
    {
        Queue::fake();
        $product = TrackedProduct::factory()->status(ProductStatus::Historical)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.hub.products.process', $product))->assertRedirect(route('admin.hub.products.show', $product));
        $this->post(route('admin.hub.products.process', $product))->assertSessionHasErrors('review');

        Queue::assertPushed(ProcessProduct::class, 1);
    }

    /**
     * @param  array<string, mixed>  $productAttributes
     * @param  array<string, mixed>  $proposalAttributes
     */
    private function productWithProposal(Shop $shop, ProductStatus $status, array $productAttributes = [], array $proposalAttributes = []): TrackedProduct
    {
        $product = TrackedProduct::factory()->for($shop)->status($status)->create(['reference' => 'AB1C234567', ...$productAttributes]);
        Proposal::factory()->for($product, 'product')->create($proposalAttributes);

        return $product;
    }
}
