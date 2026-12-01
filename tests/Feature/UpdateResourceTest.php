<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_event_can_be_replaced_with_put(): void
    {
        $event = Event::factory()->create(['name' => 'Old name', 'budget' => 1000]);

        $this->actingAs($event->user, 'jwt')
            ->putJson("/api/v1/events/{$event->id}", [
                'name' => 'New name',
                'description' => 'A fresh description.',
                'location' => 'Cebu',
                'starts_at' => now()->addMonths(2)->toIso8601String(),
                'status' => 'published',
                'budget' => 25000,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New name')
            ->assertJsonPath('data.location', 'Cebu')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.budget', 25000);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'name' => 'New name',
            'budget' => 25000,
        ]);
    }

    public function test_put_requires_every_required_event_field(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($event->user, 'jwt')
            ->putJson("/api/v1/events/{$event->id}", ['name' => 'Only a name'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['location', 'starts_at', 'status', 'budget']);
    }

    public function test_another_user_cannot_replace_an_event(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create(), 'jwt')
            ->putJson("/api/v1/events/{$event->id}", [
                'name' => 'Hijacked',
                'location' => 'Nowhere',
                'starts_at' => now()->addMonth()->toIso8601String(),
                'status' => 'published',
                'budget' => 1,
            ])
            ->assertForbidden();
    }

    public function test_guest_and_expense_can_be_replaced_with_put(): void
    {
        $event = Event::factory()->create();
        $guest = Guest::factory()->for($event)->create(['name' => 'Old guest']);
        $expense = Expense::factory()->for($event)->for($event->user)->create(['amount' => 100]);

        $this->actingAs($event->user, 'jwt')
            ->putJson("/api/v1/events/{$event->id}/guests/{$guest->id}", [
                'name' => 'Ana Cruz',
                'email' => 'ana@example.com',
                'phone' => null,
                'rsvp_status' => 'accepted',
                'party_size' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ana Cruz')
            ->assertJsonPath('data.party_size', 3);

        $this->assertNotNull($guest->fresh()->responded_at);

        $this->actingAs($event->user, 'jwt')
            ->putJson("/api/v1/events/{$event->id}/expenses/{$expense->id}", [
                'category' => 'venue',
                'description' => 'Function hall rental',
                'amount' => 8000,
                'incurred_on' => now()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.category', 'venue')
            ->assertJsonPath('data.amount', 8000);
    }

    public function test_a_contribution_can_be_replaced_with_put(): void
    {
        $event = Event::factory()->create();
        $contribution = Contribution::factory()->for($event)->create(['method' => 'cash']);

        $this->actingAs($event->user, 'jwt')
            ->putJson("/api/v1/events/{$event->id}/contributions/{$contribution->id}", [
                'contributor_name' => 'Sponsor Co',
                'amount' => 3000,
                'method' => 'bank',
                'received_on' => now()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.contributor_name', 'Sponsor Co')
            ->assertJsonPath('data.method', 'bank');
    }
}
