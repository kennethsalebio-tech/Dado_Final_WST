<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatchResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_event_can_be_partially_updated(): void
    {
        $event = Event::factory()->create([
            'name' => 'Original name',
            'location' => 'Manila',
            'budget' => 1000,
        ]);

        $this->actingAs($event->user, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}", ['budget' => 7500])
            ->assertOk()
            ->assertJsonPath('data.name', 'Original name')
            ->assertJsonPath('data.location', 'Manila')
            ->assertJsonPath('data.budget', 7500);
    }

    public function test_changing_an_rsvp_status_records_the_response_time(): void
    {
        $event = Event::factory()->create();
        $guest = Guest::factory()->for($event)->create([
            'name' => 'Ana Cruz',
            'rsvp_status' => 'invited',
            'responded_at' => null,
        ]);

        $this->actingAs($event->user, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}/guests/{$guest->id}", [
                'rsvp_status' => 'declined',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Cruz')
            ->assertJsonPath('data.rsvp_status', 'declined');

        $this->assertNotNull($guest->fresh()->responded_at);
    }

    public function test_expenses_and_contributions_can_be_partially_updated(): void
    {
        $event = Event::factory()->create();
        $expense = Expense::factory()->for($event)->for($event->user)->create(['amount' => 100]);
        $contribution = Contribution::factory()->for($event)->create(['method' => 'cash']);

        $this->actingAs($event->user, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}/expenses/{$expense->id}", ['amount' => 999])
            ->assertOk()
            ->assertJsonPath('data.amount', 999);

        $this->actingAs($event->user, 'jwt')
            ->patchJson("/api/v1/events/{$event->id}/contributions/{$contribution->id}", ['method' => 'gcash'])
            ->assertOk()
            ->assertJsonPath('data.method', 'gcash');
    }

    public function test_another_user_cannot_patch_an_event(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create(), 'jwt')
            ->patchJson("/api/v1/events/{$event->id}", ['budget' => 1])
            ->assertForbidden();
    }
}
