<?php

namespace Tests\Feature\Admin;

use App\Enums\ProductStatus;
use App\Models\Shop;
use App\Models\TrackedProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_cannot_view_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_admin_can_view_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Amministratore',
        ]);
        User::factory()->create([
            'name' => 'Giulia Bianchi',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Giulia Bianchi');
        $response->assertSee('Amministratore');
    }

    public function test_the_dashboard_counts_the_sheets_waiting_and_lists_the_shops(): void
    {
        $shop = Shop::factory()->create(['name' => 'Negozio Prova', 'is_paused' => true]);
        TrackedProduct::factory()->for($shop)->count(2)->create(['status' => ProductStatus::InReview]);
        TrackedProduct::factory()->for($shop)->create(['status' => ProductStatus::Error]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertViewHas('work', fn (array $work): bool => $work['review'] === 2 && $work['errors'] === 1 && $work['detected'] === 3);
        $response->assertSeeInOrder(['Negozio Prova', 'In pausa']);
        $response->assertSee('title="Schede da revisionare">2<', false);
    }

    public function test_the_dashboard_shares_the_layout_and_the_sections_of_the_review_console(): void
    {
        $shop = Shop::factory()->create(['name' => 'Negozio Prova', 'logo_url' => 'https://negozio.test/logo.png']);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('<title>Dashboard · Negozio Prova</title>', false);
        $response->assertSee('<img src="https://negozio.test/logo.png" alt="Negozio Prova"', false);
        $response->assertSee('Area riservata');
        $response->assertDontSee('Revisione schede prodotto');

        foreach ([
            route('admin.hub.products.index', ['shop' => $shop->id]),
            route('admin.hub.shops.categories.index', $shop),
            route('admin.hub.shops.brands.index', $shop),
            route('admin.hub.shops.index'),
            route('admin.dashboard'),
            route('admin.users.index'),
        ] as $address) {
            $response->assertSee('href="'.e($address).'"', false);
        }
    }

    public function test_dashboard_escapes_user_provided_names(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create([
            'name' => "<script>alert('xss')</script>",
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }
}
