<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_list_and_filter_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->staff()->create(['name' => 'Staff One']);
        User::factory()->viewer()->create(['name' => 'Viewer One']);

        $this->actingAs($admin, 'jwt')
            ->getJson('/api/v1/users?filter[role]=staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Staff One')
            ->assertJsonPath('data.0.role', 'staff');
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $organizer = User::factory()->create();

        $this->actingAs($organizer, 'jwt')
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_an_admin_can_create_an_account_with_a_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'jwt')
            ->postJson('/api/v1/users', [
                'name' => 'New Staff',
                'email' => 'newstaff@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'staff',
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'newstaff@example.com')
            ->assertJsonPath('data.role', 'staff');

        $this->assertDatabaseHas('users', [
            'email' => 'newstaff@example.com',
            'role' => 'staff',
        ]);
    }

    public function test_an_admin_can_update_and_delete_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->viewer()->create(['name' => 'Old Name']);

        $this->actingAs($admin, 'jwt')
            ->patchJson("/api/v1/users/{$user->id}", [
                'name' => 'New Name',
                'role' => 'staff',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.role', 'staff');

        $this->actingAs($admin, 'jwt')
            ->deleteJson("/api/v1/users/{$user->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_emails_remain_unique(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->create();

        $this->actingAs($admin, 'jwt')
            ->postJson('/api/v1/users', [
                'name' => 'Duplicate',
                'email' => $existing->email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'viewer',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
