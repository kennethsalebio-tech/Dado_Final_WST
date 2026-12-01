<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_can_be_sorted_by_budget(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create(['name' => 'Middle', 'budget' => 200]);
        Event::factory()->for($user)->create(['name' => 'Cheapest', 'budget' => 100]);
        Event::factory()->for($user)->create(['name' => 'Priciest', 'budget' => 300]);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?sort=budget')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Cheapest')
            ->assertJsonPath('data.2.name', 'Priciest');
    }

    public function test_events_can_be_sorted_by_multiple_columns(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create(['name' => 'Budget', 'budget' => 100]);
        Event::factory()->for($user)->create(['name' => 'Largest', 'budget' => 300]);
        Event::factory()->for($user)->create(['name' => 'Aardvark', 'budget' => 300]);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?sort=-budget,name')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Aardvark')
            ->assertJsonPath('data.1.name', 'Largest')
            ->assertJsonPath('data.2.name', 'Budget');
    }

    public function test_unknown_sort_columns_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?sort=password')
            ->assertUnprocessable();
    }

    public function test_nested_resources_can_be_sorted(): void
    {
        $event = Event::factory()->create();
        Guest::factory()->for($event)->create(['name' => 'Ana']);
        Guest::factory()->for($event)->create(['name' => 'Zoe']);
        Expense::factory()->for($event)->for($event->user)->create(['amount' => 900]);
        Expense::factory()->for($event)->for($event->user)->create(['amount' => 100]);

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/guests?sort=-name")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Zoe');

        $this->actingAs($event->user, 'jwt')
            ->getJson("/api/v1/events/{$event->id}/expenses?sort=amount")
            ->assertOk()
            ->assertJsonPath('data.0.amount', 100);
    }
}
