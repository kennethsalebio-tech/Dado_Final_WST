<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventIncludeTest extends TestCase
{
    use RefreshDatabase;

    public function test_requested_relations_are_included(): void
    {
        $event = Event::factory()->create();
        Guest::factory()->count(2)->for($event)->create();

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}?include=guests")
            ->assertOk()
            ->assertJsonCount(2, 'data.guests')
            ->assertJsonMissingPath('data.expenses')
            ->assertJsonMissingPath('data.finance');
    }

    public function test_finance_summary_is_returned_when_requested(): void
    {
        $event = Event::factory()->create(['budget' => 1000]);
        Expense::factory()->for($event)->for($event->user)->create(['amount' => 300]);
        Contribution::factory()->for($event)->create(['amount' => 100]);

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}?include=expenses,contributions")
            ->assertOk()
            ->assertJsonCount(1, 'data.expenses')
            ->assertJsonCount(1, 'data.contributions')
            ->assertJsonPath('data.finance.budget', 1000)
            ->assertJsonPath('data.finance.total_expenses', 300)
            ->assertJsonPath('data.finance.total_contributions', 100)
            ->assertJsonPath('data.finance.balance', 800);
    }

    public function test_includes_work_on_the_event_listing(): void
    {
        $event = Event::factory()->create(['budget' => 500]);
        Contribution::factory()->for($event)->create(['amount' => 250]);

        $this->actingAs($event->user, 'jwt')
            ->getJson('/api/v1/events?include=finance')
            ->assertOk()
            ->assertJsonPath('data.0.finance.balance', 750);
    }

    public function test_unknown_includes_are_rejected(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}?include=secrets")
            ->assertUnprocessable();
    }
}
