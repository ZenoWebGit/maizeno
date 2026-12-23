<?php

namespace Tests\Feature\Hub;

use App\Enums\AutonomyLevel;
use App\Enums\ProductStatus;
use App\Hub\Sync\EventPoller;
use App\Jobs\ProcessProduct;
use App\Models\AuditLog;
use App\Models\Shop;
use App\Models\TrackedProduct;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakesShopModule;
use Tests\TestCase;

class EventPollerTest extends TestCase
{
    use FakesShopModule, LazilyRefreshDatabase;

    public function test_in_simulation_a_new_product_is_tracked_and_left_as_it_is(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::Simulation)->create(['event_cursor' => 4]);
        $this->fakeEvents([['id' => 5, 'id_product' => 501, 'type' => 'product_add', 'reference' => 'AB1', 'active' => true]], 5);

        $handled = app(EventPoller::class)->poll($shop);

        $this->assertSame(1, $handled);
        $this->assertSame(['action' => 'eventi', 'after' => 4, 'limit' => config('hub.shop.events_per_poll')], $this->moduleCalls[0]);
        $this->assertSame([], $this->moduleCallsTo('stato'));

        $product = $shop->products()->sole();
        $this->assertSame(501, $product->external_id);
        $this->assertSame(ProductStatus::Detected, $product->status);
        $this->assertTrue($product->is_active_on_shop);
        $this->assertSame(5, $shop->refresh()->event_cursor);
        $this->assertNotNull($shop->last_polled_at);
    }

    public function test_from_full_review_up_a_new_product_is_taken_offline_at_detection(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        $this->fakeEvents([['id' => 1, 'id_product' => 501, 'type' => 'product_add', 'active' => true]], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertSame([['action' => 'stato', 'id_product' => 501, 'active' => false, 'review_state' => 'in_attesa']], $this->moduleCallsTo('stato'));
        $this->assertFalse($shop->products()->sole()->is_active_on_shop);
        $this->assertSame(1, AuditLog::query()->where('action', 'deactivated_on_detection')->count());
    }

    public function test_a_product_already_tracked_is_not_created_or_deactivated_again(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        TrackedProduct::factory()->for($shop)->status(ProductStatus::Approved)->create(['external_id' => 501]);
        $this->fakeEvents([['id' => 1, 'id_product' => 501, 'type' => 'reconciled']], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertSame(1, $shop->products()->count());
        $this->assertSame([], $this->moduleCallsTo('stato'));
    }

    public function test_updates_of_products_the_hub_does_not_follow_are_ignored(): void
    {
        $shop = Shop::factory()->create();
        $this->fakeEvents([['id' => 1, 'id_product' => 900, 'type' => 'product_update']], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertSame(0, $shop->products()->count());
        $this->assertSame(1, $shop->refresh()->event_cursor);
    }

    public function test_an_update_restarts_the_quiet_period_of_a_product_still_being_written(): void
    {
        $shop = Shop::factory()->create();
        $product = TrackedProduct::factory()->for($shop)->create(['external_id' => 501, 'last_event_at' => now()->subMinutes(10)]);
        $this->fakeEvents([['id' => 1, 'id_product' => 501, 'type' => 'image_add']], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertTrue($product->refresh()->last_event_at->isAfter(now()->subMinute()));
    }

    public function test_an_overwrite_of_approved_texts_is_recorded_once(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        $product = TrackedProduct::factory()->for($shop)->status(ProductStatus::Approved)->create(['external_id' => 501, 'approved_fields_hash' => 'aaa']);
        $this->fakeEvents([
            ['id' => 1, 'id_product' => 501, 'type' => 'product_update', 'fields_hash' => 'aaa'],
            ['id' => 2, 'id_product' => 501, 'type' => 'product_update', 'fields_hash' => 'bbb'],
            ['id' => 3, 'id_product' => 501, 'type' => 'product_update', 'fields_hash' => 'bbb'],
        ], 3);

        app(EventPoller::class)->poll($shop);

        $this->assertSame(1, AuditLog::query()->where('action', 'approved_fields_overwritten')->count());
        $this->assertSame('bbb', $product->refresh()->approved_fields_hash);
    }

    public function test_a_product_in_review_reactivated_by_someone_else_is_recorded(): void
    {
        $shop = Shop::factory()->level(AutonomyLevel::FullReview)->create();
        $product = TrackedProduct::factory()->for($shop)->status(ProductStatus::InReview)->create(['external_id' => 501, 'is_active_on_shop' => false]);
        $this->fakeEvents([['id' => 1, 'id_product' => 501, 'type' => 'product_update', 'active' => true]], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertTrue($product->refresh()->is_active_on_shop);
        $this->assertSame(1, AuditLog::query()->where('action', 'reactivated_externally')->count());
        $this->assertSame([], $this->moduleCallsTo('stato'));
    }

    public function test_a_product_deleted_on_the_shop_is_excluded(): void
    {
        $shop = Shop::factory()->create();
        $product = TrackedProduct::factory()->for($shop)->create(['external_id' => 501]);
        $this->fakeEvents([['id' => 1, 'id_product' => 501, 'type' => 'product_delete']], 1);

        app(EventPoller::class)->poll($shop);

        $this->assertSame(ProductStatus::Excluded, $product->refresh()->status);
    }

    public function test_only_products_quiet_for_long_enough_are_queued(): void
    {
        Queue::fake();
        $shop = Shop::factory()->create();
        $settled = TrackedProduct::factory()->for($shop)->create(['last_event_at' => now()->subSeconds(config('hub.shop.settle_seconds') + 5)]);
        $fresh = TrackedProduct::factory()->for($shop)->create(['last_event_at' => now()]);
        $historical = TrackedProduct::factory()->for($shop)->status(ProductStatus::Historical)->create(['last_event_at' => now()->subDay()]);

        $queued = app(EventPoller::class)->dispatchSettled($shop);

        $this->assertSame(1, $queued);
        $this->assertSame(ProductStatus::Queued, $settled->refresh()->status);
        $this->assertSame(ProductStatus::Detected, $fresh->refresh()->status);
        $this->assertSame(ProductStatus::Historical, $historical->refresh()->status);
        Queue::assertPushed(ProcessProduct::class, 1);
        Queue::assertPushed(ProcessProduct::class, fn (ProcessProduct $job): bool => $job->productId === $settled->id);
    }

    public function test_the_poll_command_skips_paused_shops_and_survives_a_shop_in_trouble(): void
    {
        Queue::fake();
        $broken = Shop::factory()->create(['name' => 'Rotto', 'base_url' => 'https://rotto.test']);
        $working = Shop::factory()->create(['name' => 'Sano', 'base_url' => 'https://sano.test']);
        $paused = Shop::factory()->create(['is_paused' => true, 'base_url' => 'https://pausa.test']);
        $withoutSecret = Shop::factory()->create(['secret' => null, 'base_url' => 'https://senza.test']);

        Http::preventStrayRequests();
        Http::fake([
            'rotto.test/*' => Http::response(['ok' => false, 'error' => 'module_disabled'], 503),
            'sano.test/*' => Http::response(['ok' => true, 'data' => ['events' => [['id' => 9, 'id_product' => 7, 'type' => 'product_add']], 'cursor' => 9]]),
        ]);

        $this->artisan('hub:poll')->assertSuccessful();

        $this->assertStringContainsString('module_disabled', $broken->refresh()->last_error);
        $this->assertSame(9, $working->refresh()->event_cursor);
        $this->assertNull($working->last_error);
        $this->assertNull($paused->refresh()->last_polled_at);
        $this->assertNull($withoutSecret->refresh()->last_polled_at);
        Http::assertSentCount(2);
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    private function fakeEvents(array $events, int $cursor): void
    {
        $this->fakeShopModule(['eventi' => ['events' => $events, 'cursor' => $cursor]]);
    }
}
