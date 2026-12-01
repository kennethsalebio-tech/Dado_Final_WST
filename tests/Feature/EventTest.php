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

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Sooner event')
            ->assertJsonPath('data.1.name', 'Later event')
            ->assertJsonPath('data.0.organizer.id', $user->id);
    }

    public function test_a_single_event_can_be_shown(): void
    {
        $event = Event::factory()->create();

        $this->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.name', $event->name);
    }

    public function test_a_missing_event_returns_not_found(): void
    {
        $this->getJson('/api/v1/events/999')->assertNotFound();
    }
}
