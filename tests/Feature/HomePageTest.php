<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_shows_back_office_link(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Back office');
        $response->assertSee(route('admin.login'), false);
    }
}
