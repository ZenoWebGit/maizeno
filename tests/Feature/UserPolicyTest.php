<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_manage_users(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('view', $user));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('update', $user));
        $this->assertTrue($admin->can('delete', $user));
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->assertFalse($user->can('viewAny', User::class));
        $this->assertFalse($user->can('view', $other));
        $this->assertFalse($user->can('create', User::class));
        $this->assertFalse($user->can('update', $other));
        $this->assertFalse($user->can('delete', $other));
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_admin_can_delete_another_admin_when_more_than_one_exists(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('delete', $otherAdmin));
    }
}
