<?php

namespace Tests\Feature;

use App\Auth\JwtService;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GranularPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_viewer_can_read_but_not_write(): void
    {
        $viewer = User::factory()->viewer()->create();
        $token = $this->tokenFor($viewer);

        $this->withToken($token)->getJson('/api/v1/events')->assertOk();

        $this->withToken($token)->postJson('/api/v1/events', [
            'name' => 'Not allowed',
            'location' => 'Manila',
            'starts_at' => now()->addMonth()->toIso8601String(),
            'budget' => 100,
        ])->assertForbidden();
    }

    public function test_staff_can_manage_finances_but_not_create_events(): void
    {
        $staff = User::factory()->staff()->create();
        $event = Event::factory()->create();
        $token = $this->tokenFor($staff);

        $this->withToken($token)->getJson('/api/v1/events')->assertOk();

        $this->withToken($token)->postJson('/api/v1/events', [
            'name' => 'Staff event',
            'location' => 'Manila',
            'starts_at' => now()->addMonth()->toIso8601String(),
            'budget' => 100,
        ])->assertForbidden();

        $this->withToken($token)->postJson("/api/v1/events/{$event->id}/guests", [
            'name' => 'Staff added guest',
        ])->assertCreated();

        $this->withToken($token)->postJson("/api/v1/events/{$event->id}/expenses", [
            'category' => 'supplies',
            'description' => 'Name tags',
            'amount' => 250,
            'incurred_on' => now()->toDateString(),
        ])->assertCreated();
    }

    public function test_an_organizer_can_manage_their_own_events_only(): void
    {
        $organizer = User::factory()->create();
        $ownEvent = Event::factory()->for($organizer)->create();
        $otherEvent = Event::factory()->create();
        $token = $this->tokenFor($organizer);

        $this->withToken($token)->postJson('/api/v1/events', [
            'name' => 'Own event',
            'location' => 'Manila',
            'starts_at' => now()->addMonth()->toIso8601String(),
            'budget' => 5000,
        ])->assertCreated();

        $this->withToken($token)->patchJson("/api/v1/events/{$ownEvent->id}", ['budget' => 8000])
            ->assertOk();

        $this->withToken($token)->patchJson("/api/v1/events/{$otherEvent->id}", ['budget' => 1])
            ->assertForbidden();
    }

    public function test_an_admin_can_manage_any_event(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $token = $this->tokenFor($admin);

        $this->withToken($token)->patchJson("/api/v1/events/{$event->id}", ['budget' => 12345])
            ->assertOk()
            ->assertJsonPath('data.budget', 12345);

        $this->withToken($token)->deleteJson("/api/v1/events/{$event->id}")
            ->assertOk();
    }

    private function tokenFor(User $user): string
    {
        return app(JwtService::class)->issue($user, $user->role->abilities())['access_token'];
    }
}
