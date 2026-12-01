<?php

namespace Tests\Feature;

use App\Auth\JwtService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenAbilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_read_only_token_cannot_write(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issue($user, ['events:read'])['access_token'];

        $this->withToken($token)
            ->getJson('/api/v1/events')
            ->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/events', [
                'name' => 'Blocked event',
                'location' => 'Manila',
                'starts_at' => now()->addMonth()->toIso8601String(),
                'budget' => 100,
            ])
            ->assertForbidden()
            ->assertJsonPath('code', 'missing_ability');
    }

    public function test_a_write_token_cannot_read(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issue($user, ['events:write'])['access_token'];

        $this->withToken($token)->getJson('/api/v1/events')->assertForbidden();
    }

    public function test_a_wildcard_token_can_read_and_write(): void
    {
        $user = User::factory()->create();
        $token = app(JwtService::class)->issue($user, ['*'])['access_token'];

        $this->withToken($token)->getJson('/api/v1/events')->assertOk();

        $this->withToken($token)->postJson('/api/v1/events', [
            'name' => 'Allowed event',
            'location' => 'Manila',
            'starts_at' => now()->addMonth()->toIso8601String(),
            'budget' => 100,
        ])->assertCreated();
    }

    public function test_login_issues_the_full_ability_set(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->json('data.access_token');

        $abilities = app(JwtService::class)->decode($token)->abilities;

        $this->assertContains('events:read', $abilities);
        $this->assertContains('events:write', $abilities);
    }
}
