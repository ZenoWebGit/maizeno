<?php

namespace Tests\Feature;

use App\Models\Shop;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_page_shows_back_office_link(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Back office');
        $response->assertSee(route('admin.login'), false);
    }

    public function test_home_and_login_show_the_logo_of_the_only_connected_shop(): void
    {
        Shop::factory()->create(['name' => 'Negozio Prova', 'logo_url' => 'https://negozio.test/logo.png']);

        $this->get('/')
            ->assertSee('<img src="https://negozio.test/logo.png" alt="Negozio Prova"', false)
            ->assertSee('<title>Negozio Prova</title>', false);

        $this->get(route('admin.login'))
            ->assertSee('<img src="https://negozio.test/logo.png" alt="Negozio Prova"', false)
            ->assertSee('<title>Accedi · Negozio Prova</title>', false);
    }

    public function test_a_visitor_cannot_pick_a_shop_from_the_address(): void
    {
        $first = Shop::factory()->create(['name' => 'Primo Negozio', 'logo_url' => 'https://primo.test/logo.png']);
        Shop::factory()->create(['name' => 'Secondo Negozio', 'logo_url' => 'https://secondo.test/logo.png']);

        foreach (['/?shop='.$first->id, route('admin.login', ['shop' => $first->id])] as $address) {
            $this->get($address)
                ->assertOk()
                ->assertDontSee('Primo Negozio')
                ->assertDontSee('https://primo.test/logo.png')
                ->assertDontSee('https://secondo.test/logo.png');
        }
    }
}
