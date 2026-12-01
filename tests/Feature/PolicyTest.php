<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_events_and_guest_lists(): void
    {
        $event = Event::factory()->create();
        Guest::factory()->for($event)->create();
        $viewer = User::factory()->create();

        $this->actingAs($viewer, 'jwt')
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk();

        $this->actingAs($viewer, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/guests")
            ->assertOk();
    }

    public function test_only_the_organizer_can_change_nested_records(): void
    {
        $event = Event::factory()->create();
        $guest = Guest::factory()->for($event)->create();
        $expense = Expense::factory()->for($event)->for($event->user)->create();
        $contribution = Contribution::factory()->for($event)->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}/guests/{$guest->id}", ['name' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($intruder, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}/expenses/{$expense->id}", ['amount' => 1])
            ->assertForbidden();

        $this->actingAs($intruder, 'jwt')
            ->deleteJson("/api/v1/events/{$event->id}/contributions/{$contribution->id}")
            ->assertForbidden();

        $this->actingAs($intruder, 'jwt')
            ->postJson("/api/v1/events/{$event->id}/expenses", [
                'category' => 'other',
                'description' => 'Unauthorized',
                'amount' => 1,
                'incurred_on' => now()->toDateString(),
            ])
            ->assertForbidden();
    }
}
