<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_organizer_can_delete_their_event_with_its_finances(): void
    {
        $event = Event::factory()->create();
        $guest = Guest::factory()->for($event)->create();
        $expense = Expense::factory()->for($event)->for($event->user)->create();
        $contribution = Contribution::factory()->for($event)->create();

        $this->actingAs($event->user, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Event deleted.');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
        $this->assertDatabaseMissing('contributions', ['id' => $contribution->id]);
    }

    public function test_another_user_cannot_delete_an_event(): void
    {
        $event = Event::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_nested_resources_can_be_deleted_by_the_organizer(): void
    {
        $event = Event::factory()->create();
        $guest = Guest::factory()->for($event)->create();
        $expense = Expense::factory()->for($event)->for($event->user)->create();
        $contribution = Contribution::factory()->for($event)->create();

        $this->actingAs($event->user, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}/guests/{$guest->id}")
            ->assertOk();
        $this->actingAs($event->user, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}/expenses/{$expense->id}")
            ->assertOk();
        $this->actingAs($event->user, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}/contributions/{$contribution->id}")
            ->assertOk();

        $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
        $this->assertDatabaseMissing('contributions', ['id' => $contribution->id]);
    }
}
