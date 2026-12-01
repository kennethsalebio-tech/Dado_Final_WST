<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NestedResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_guests_are_listed(): void
    {
        $event = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        Guest::factory()->for($event)->create(['name' => 'Ana Cruz']);
        Guest::factory()->for($event)->create(['name' => 'Ben Cruz']);
        Guest::factory()->for($otherEvent)->create(['name' => 'Not invited']);

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/guests")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ana Cruz')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_a_guest_from_another_event_is_not_found(): void
    {
        $event = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        $guest = Guest::factory()->for($otherEvent)->create();

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/guests/{$guest->id}")
            ->assertNotFound();
    }

    public function test_event_expenses_are_listed_with_recorders(): void
    {
        $event = Event::factory()->create();
        Expense::factory()->for($event)->for($event->user)->create([
            'category' => 'catering',
            'amount' => 2500,
        ]);

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/expenses")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'catering')
            ->assertJsonPath('data.0.recorded_by.id', $event->user_id);
    }

    public function test_event_contributions_are_listed(): void
    {
        $event = Event::factory()->create();
        Contribution::factory()->for($event)->create([
            'contributor_name' => 'Sponsor Co',
            'amount' => 5000,
            'method' => 'bank',
        ]);

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/contributions")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.contributor_name', 'Sponsor Co')
            ->assertJsonPath('data.0.method', 'bank');
    }
}
