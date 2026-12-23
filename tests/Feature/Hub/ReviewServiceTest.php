<?php

namespace Tests\Feature\Hub;

use App\Enums\AutonomyLevel;
use App\Enums\CategoryLabel;
use App\Enums\ProductStatus;
use App\Enums\ReviewAction;
use App\Hub\Review\ReviewService;
use App\Jobs\ProcessProduct;
use App\Models\Proposal;
use App\Models\Shop;
use App\Models\ShopCategory;
use App\Models\TrackedProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class ReviewServiceTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_approving_with_a_correction_writes_the_final_texts_and_activates(): void
    {
        [$proposal, $user] = $this->proposal(AutonomyLevel::FullReview, ProductStatus::InReview);

        $review = app(ReviewService::class)->approve($proposal, $user, ['name' => 'Felpa uomo con zip AB1C234567', 'secondary_category_ids' => [44]], true, 35);

        $this->assertSame('Felpa uomo con zip AB1C234567', $this->moduleCallsTo('applica')[0]['texts']['name']);
        $this->assertSame([44], $this->moduleCallsTo('applica')[0]['add_categories']);
        $this->assertSame([['action' => 'stato', 'id_product' => 501, 'active' => true, 'review_state' => 'approvato']], $this->moduleCallsTo('stato'));

        $this->assertSame(ReviewAction::Approved, $review->action);
        $this->assertSame(35, $review->seconds_spent);
        $this->assertSame(['name', 'secondary_category_ids'], array_keys($review->changes));
        $this->assertSame('Felpa uomo con cappuccio e logo AB1C234567', $review->changes['name']['from']);

        $product = $proposal->product->refresh();
        $this->assertSame(ProductStatus::Approved, $product->status);
        $this->assertTrue($product->is_active_on_shop);
        $this->assertSame($user->id, $product->approved_by);
        $this->assertSame('hash-from-shop', $product->approved_fields_hash);
        $this->assertSame('Felpa uomo con zip AB1C234567', $proposal->refresh()->fields['name']);
    }

    public function test_approving_without_activation_leaves_the_product_offline(): void
    {
        [$proposal, $user] = $this->proposal(AutonomyLevel::FullReview, ProductStatus::InReview);

        $review = app(ReviewService::class)->approve($proposal, $user, [], false);

        $this->assertSame([['action' => 'stato', 'id_product' => 501, 'review_state' => 'approvato']], $this->moduleCallsTo('stato'));
        $this->assertSame(ReviewAction::ApprovedWithoutActivation, $review->action);
        $this->assertNull($review->changes);
        $this->assertFalse($proposal->product->refresh()->is_active_on_shop);
    }

    public function test_in_simulation_an_approval_is_recorded_and_the_shop_is_not_touched(): void
    {
        [$proposal, $user] = $this->proposal(AutonomyLevel::Simulation, ProductStatus::ProposalReady);

        $review = app(ReviewService::class)->approve($proposal, $user, ['name' => 'Felpa uomo con zip AB1C234567'], true);

        $this->assertSame([], $this->moduleCalls);
        $this->assertSame(ReviewAction::ApprovedWithoutActivation, $review->action);
        $this->assertSame(ProductStatus::Approved, $proposal->product->refresh()->status);
    }

    public function test_fields_a_reviewer_may_not_edit_are_ignored(): void
    {
        [$proposal, $user] = $this->proposal(AutonomyLevel::Simulation, ProductStatus::ProposalReady);

        $review = app(ReviewService::class)->approve($proposal, $user, ['meta_title' => 'Titolo', 'link_rewrite' => 'nuovo-indirizzo'], false);

        $this->assertNull($review->changes);
        $this->assertArrayNotHasKey('meta_title', $proposal->refresh()->fields);
        $this->assertArrayNotHasKey('link_rewrite', $proposal->fields);
    }

    public function test_sending_back_queues_a_new_attempt_with_the_note(): void
    {
        Queue::fake();
        [$proposal, $user] = $this->proposal(AutonomyLevel::FullReview, ProductStatus::InReview);
        $proposal->product->runs()->create(['idempotency_key' => 'k1', 'status' => 'completed']);

        $review = app(ReviewService::class)->sendBack($proposal, $user, 'Il cappuccio non c\'è');

        $this->assertSame(ReviewAction::SentBack, $review->action);
        $product = $proposal->product->refresh();
        $this->assertSame(ProductStatus::Queued, $product->status);
        $this->assertSame(2, $product->attempt);
        Queue::assertPushed(ProcessProduct::class, fn (ProcessProduct $job): bool => $job->productId === $product->id && $job->note === 'Il cappuccio non c\'è');
    }

    public function test_restoring_asks_the_shop_for_the_original_and_excludes_the_product(): void
    {
        [$proposal, $user] = $this->proposal(AutonomyLevel::FullReview, ProductStatus::InReview);

        app(ReviewService::class)->restore($proposal->product, $user);

        $this->assertSame([['action' => 'applica', 'id_product' => 501, 'id_lang' => 1, 'restore' => true]], $this->moduleCalls);
        $this->assertSame(ProductStatus::Excluded, $proposal->product->refresh()->status);
        $this->assertSame(ReviewAction::Restored, $proposal->reviews()->sole()->action);
    }

    public function test_a_historical_product_can_be_processed_on_demand(): void
    {
        Queue::fake();
        $product = TrackedProduct::factory()->status(ProductStatus::Historical)->create();

        app(ReviewService::class)->processNow($product, User::factory()->admin()->create());

        $this->assertSame(ProductStatus::Queued, $product->refresh()->status);
        $this->assertSame(1, $product->attempt);
        Queue::assertPushed(ProcessProduct::class, 1);
    }

    /**
     * @return array{Proposal, User}
     */
    private function proposal(AutonomyLevel $level, ProductStatus $status): array
    {
        $shop = Shop::factory()->level($level)->create();
        ShopCategory::factory()->for($shop)->label(CategoryLabel::Stable)->create(['external_id' => 44, 'name' => 'Felpa con zip']);

        $product = TrackedProduct::factory()->for($shop)->status($status)->create([
            'external_id' => 501,
            'reference' => 'AB1C234567',
            'is_active_on_shop' => false,
        ]);

        $this->fakeShopModule(['applica' => ['fields_hash' => 'hash-from-shop']]);

        return [Proposal::factory()->for($product, 'product')->create(), User::factory()->admin()->create()];
    }
}
