<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_cannot_list_users(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_cannot_list_users(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_list_users(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create([
            'name' => 'Luca Verdi',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Luca Verdi');
        $response->assertSee($user->email);
    }

    public function test_admin_can_create_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Mario Rossi',
            'email' => 'mario@maizeno.it',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_admin' => '0',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'Mario Rossi',
            'email' => 'mario@maizeno.it',
            'is_admin' => false,
        ]);
    }

    public function test_creating_user_requires_valid_payload(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->from(route('admin.users.create'))->post(route('admin.users.store'), []);

        $response->assertRedirect(route('admin.users.create'));
        $response->assertSessionHasErrors([
            'name' => 'Inserisci il nome.',
            'email' => 'Inserisci l\'indirizzo email.',
            'password' => 'Inserisci la password.',
        ]);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_can_update_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create([
            'name' => 'Nome Vecchio',
            'email' => 'vecchio@maizeno.it',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Nome Nuovo',
            'email' => 'nuovo@maizeno.it',
            'is_admin' => '0',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome Nuovo',
            'email' => 'nuovo@maizeno.it',
        ]);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $user));

        $response->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($user);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $admin));

        $response->assertForbidden();
        $this->assertModelExists($admin);
    }

    public function test_users_index_escapes_dangerous_names(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create([
            'name' => "<script>alert('xss')</script>",
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }
}
