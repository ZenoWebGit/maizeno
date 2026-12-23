<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_page_is_rendered(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertSee('Entra nel back office');
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@maizeno.it',
        ]);

        $response = $this->post(route('admin.login.store'), [
            'email' => 'admin@maizeno.it',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@maizeno.it',
        ]);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin@maizeno.it',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors([
            'email' => 'Le credenziali inserite non sono corrette.',
        ]);
    }

    public function test_non_admin_cannot_login_to_back_office(): void
    {
        User::factory()->create([
            'email' => 'utente@maizeno.it',
        ]);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'utente@maizeno.it',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), []);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors([
            'email' => 'Inserisci l\'indirizzo email.',
            'password' => 'Inserisci la password.',
        ]);
        $this->assertGuest();
    }

    public function test_authenticated_admin_is_redirected_from_login_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.login'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.logout'));

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
    }

    public function test_login_is_rate_limited_after_too_many_failures(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@maizeno.it',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->from(route('admin.login'))->post(route('admin.login.store'), [
                'email' => 'admin@maizeno.it',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin@maizeno.it',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Troppi tentativi di accesso.',
            session('errors')->first('email'),
        );
    }
}
