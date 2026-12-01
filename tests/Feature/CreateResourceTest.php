<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_create_an_event(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'jwt')->postJson('/api/v1/events', [
            'name' => 'Wedding Reception',
            'description' => 'Dinner and dancing.',
            'location' => 'Manila',
            'starts_at' => now()->addMonth()->toIso8601String(),
            'budget' => 50000,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Wedding Reception')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.budget', 50000);

        $this->assertDatabaseHas('events', [
            'name' => 'Wedding Reception',
            'user_id' => $user->id,
            'status' => 'draft',
        ]);
    }

    public function test_event_creation_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'jwt')
            ->postJson('/api/v1/events', ['name' => 'Incomplete'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['location', 'starts_at', 'budget']);
    }

    public function test_an_organizer_can_add_a_guest(): void
    {
        $event = Event::factory()->create();

        $response = $this->actingAs($event->user, 'jwt')->postJson(
            "/api/v1/events/{$event->id}/guests",
            [
                'name' => 'Ana Cruz',
                'email' => 'ana@example.com',
                'rsvp_status' => 'accepted',
                'party_size' => 2,
            ],
        );

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Ana Cruz')
            ->assertJsonPath('data.rsvp_status', 'accepted');

        $this->assertNotNull($response->json('data.responded_at'));
    }

    public function test_another_user_cannot_add_a_guest(): void
    {
        $event = Event::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser, 'jwt')
            ->postJson("/api/v1/events/{$event->id}/guests", ['name' => 'Intruder'])
            ->assertForbidden();
    }

    public function test_an_organizer_can_record_an_expense(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($event->user, 'jwt')
            ->postJson("/api/v1/events/{$event->id}/expenses", [
                'category' => 'catering',
                'description' => 'Dinner for 50 guests',
                'amount' => 12500.50,
                'incurred_on' => now()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 12500.5)
            ->assertJsonPath('data.recorded_by.id', $event->user_id);
    }

    public function test_a_contribution_must_reference_a_guest_of_the_same_event(): void
    {
        $event = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        $foreignGuest = Guest::factory()->for($otherEvent)->create();

        $this->actingAs($event->user, 'jwt')
            ->postJson("/api/v1/events/{$event->id}/contributions", [
                'guest_id' => $foreignGuest->id,
                'contributor_name' => 'Ana Cruz',
                'amount' => 1000,
                'method' => 'gcash',
                'received_on' => now()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id']);
    }
}
