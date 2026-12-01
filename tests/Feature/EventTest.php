<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_are_listed_in_start_order(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create([
            'name' => 'Later event',
            'starts_at' => now()->addMonth(),
        ]);
        Event::factory()->for($user)->create([
            'name' => 'Sooner event',
            'starts_at' => now()->addWeek(),
        ]);

        $response = $this->actingAs($user, 'jwt')->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Sooner event')
            ->assertJsonPath('data.1.name', 'Later event')
            ->assertJsonPath('data.0.organizer.id', $user->id)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 15);
    }

    public function test_event_payloads_have_a_stable_shape(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'description',
                    'location',
                    'starts_at',
                    'status',
                    'budget',
                    'organizer' => ['id', 'name', 'email'],
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonMissingPath('data.organizer.password');
    }

    public function test_event_lists_omit_descriptions_and_other_organizer_emails(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        Event::factory()->for($owner)->create();

        $this->actingAs($viewer, 'jwt')
            ->getJson('/api/v1/events')
            ->assertOk()
            ->assertJsonMissingPath('data.0.description')
            ->assertJsonMissingPath('data.0.organizer.email');
    }

    public function test_a_single_event_can_be_shown(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.name', $event->name);
    }

    public function test_a_missing_event_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create(), 'jwt')
            ->getJson('/api/v1/events/999')
            ->assertNotFound();
    }
}
