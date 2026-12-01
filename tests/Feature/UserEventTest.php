<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_users_events_are_listed_without_other_organizers_events(): void
    {
        $organizer = User::factory()->create();
        Event::factory()->for($organizer)->create(['name' => 'Own event']);
        Event::factory()->create(['name' => 'Someone else event']);

        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer, 'jwt')
            ->getJson("/api/v1/users/{$organizer->id}/events")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Own event')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_a_users_events_support_filters_includes_and_sorting(): void
    {
        $organizer = User::factory()->create();
        $first = Event::factory()->for($organizer)->create([
            'name' => 'Cheap event',
            'budget' => 100,
        ]);
        Event::factory()->for($organizer)->create([
            'name' => 'Expensive event',
            'budget' => 9000,
        ]);
        Contribution::factory()->for($first)->create(['amount' => 250]);

        $this->actingAs($organizer, 'jwt')
            ->getJson("/api/v1/users/{$organizer->id}/events?sort=-budget&include=finance")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Expensive event')
            ->assertJsonPath('data.1.name', 'Cheap event')
            ->assertJsonPath('data.1.finance.balance', 350);
    }

    public function test_a_user_event_must_belong_to_that_user(): void
    {
        $organizer = User::factory()->create();
        $otherEvent = Event::factory()->create();

        $this->actingAs($organizer, 'jwt')
            ->getJson("/api/v1/users/{$organizer->id}/events/{$otherEvent->id}")
            ->assertNotFound();
    }

    public function test_a_user_event_can_be_shown(): void
    {
        $organizer = User::factory()->create();
        $event = Event::factory()->for($organizer)->create();

        $this->actingAs($organizer, 'jwt')
            ->getJson("/api/v1/users/{$organizer->id}/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id);
    }
}
