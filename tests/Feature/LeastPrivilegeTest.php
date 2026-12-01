<?php

namespace Tests\Feature;

use App\Auth\JwtService;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeastPrivilegeTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_ignores_an_attempted_role_escalation(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'viewer');

        $this->assertDatabaseHas('users', [
            'email' => 'sneaky@example.com',
            'role' => 'viewer',
        ]);
    }

    public function test_a_new_viewer_token_has_only_read_abilities(): void
    {
        $user = User::factory()->viewer()->create();
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('data.access_token');

        $abilities = app(JwtService::class)->decode($token)->abilities;

        $this->assertSame(['events:read'], $abilities);
    }

    public function test_an_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'jwt')
            ->deleteJson("/api/v1/users/{$admin->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'jwt')
            ->patchJson("/api/v1/users/{$admin->id}", ['role' => 'staff'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_an_admin_can_step_down_when_another_admin_remains(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin, 'jwt')
            ->patchJson("/api/v1/users/{$admin->id}", ['role' => 'staff'])
            ->assertOk()
            ->assertJsonPath('data.role', 'staff');
    }
}
